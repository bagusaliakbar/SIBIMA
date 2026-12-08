<?php

namespace App\Services;

use InvalidArgumentException;
use RuntimeException;

class WebAuthnService
{
    public const ALG_ES256 = -7;
    public const ALG_RS256 = -257;
    private const MAX_CBOR_DEPTH = 16;
    private const MAX_CBOR_ITEMS = 128;

    public function generateChallenge(int $bytes = 32): string
    {
        return $this->base64UrlEncode(random_bytes($bytes));
    }

    public function base64UrlEncode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    public function base64UrlDecode(string $encoded): string
    {
        $encoded = trim($encoded);
        if ($encoded === '') {
            throw new InvalidArgumentException('Data Base64URL kosong.');
        }

        $b64 = strtr($encoded, '-_', '+/');
        $padding = strlen($b64) % 4;
        if ($padding !== 0) {
            $b64 .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode($b64, true);
        if ($decoded === false) {
            throw new InvalidArgumentException('Format Base64URL tidak valid.');
        }

        return $decoded;
    }

    /**
     * Verify a WebAuthn credential creation (attestation) payload and extract public key PEM.
     *
     * @return array{credential_id: string, public_key_pem: string, algorithm: int, sign_count: int}
     */
    public function verifyRegistration(
        string $clientDataJsonB64,
        string $attestationObjectB64,
        string $expectedChallengeB64,
        string $expectedOrigin,
        string $expectedRpId
    ): array {
        $clientDataRaw = $this->base64UrlDecode($clientDataJsonB64);
        $this->assertClientData($clientDataRaw, 'webauthn.create', $expectedChallengeB64, $expectedOrigin);

        $attestationRaw = $this->base64UrlDecode($attestationObjectB64);
        $offset = 0;
        $attestation = $this->decodeCbor($attestationRaw, $offset);

        if (!is_array($attestation) || !isset($attestation['authData']) || !is_string($attestation['authData'])) {
            throw new RuntimeException('Data attestation WebAuthn tidak valid.');
        }

        $authData = $attestation['authData'];
        if (strlen($authData) < 55) {
            throw new RuntimeException('Authenticator data terlalu pendek.');
        }

        $this->assertRpIdAndFlags($authData, $expectedRpId, true);

        $signCount = unpack('N', substr($authData, 33, 4))[1];
        $credIdLen = unpack('n', substr($authData, 53, 2))[1];

        if ($credIdLen <= 0 || (55 + $credIdLen) >= strlen($authData)) {
            throw new RuntimeException('Panjang credential ID tidak valid.');
        }

        $credIdBin = substr($authData, 55, $credIdLen);
        $coseOffset = 55 + $credIdLen;
        $coseKey = $this->decodeCbor($authData, $coseOffset);

        if (!is_array($coseKey)) {
            throw new RuntimeException('Public key COSE tidak valid.');
        }

        [$pem, $algorithm] = $this->coseKeyToPem($coseKey);

        return [
            'credential_id' => $this->base64UrlEncode($credIdBin),
            'public_key_pem' => $pem,
            'algorithm' => $algorithm,
            'sign_count' => (int) $signCount,
        ];
    }

    /**
     * Verify a WebAuthn authentication assertion against stored credential PEM & sign count.
     *
     * @return array{sign_count: int}
     */
    public function verifyAssertion(
        string $clientDataJsonB64,
        string $authenticatorDataB64,
        string $signatureB64,
        string $publicKeyPem,
        int $storedSignCount,
        string $expectedChallengeB64,
        string $expectedOrigin,
        string $expectedRpId
    ): array {
        $clientDataRaw = $this->base64UrlDecode($clientDataJsonB64);
        $this->assertClientData($clientDataRaw, 'webauthn.get', $expectedChallengeB64, $expectedOrigin);

        $authData = $this->base64UrlDecode($authenticatorDataB64);
        if (strlen($authData) < 37) {
            throw new RuntimeException('Authenticator data assertion tidak valid.');
        }

        $this->assertRpIdAndFlags($authData, $expectedRpId, false);

        $signCount = (int) unpack('N', substr($authData, 33, 4))[1];
        if ($storedSignCount > 0 && $signCount > 0 && $signCount <= $storedSignCount) {
            throw new RuntimeException('Counter Passkey tidak valid (kemungkinan duplikasi).');
        }

        $signatureRaw = $this->base64UrlDecode($signatureB64);
        $publicKey = openssl_pkey_get_public($publicKeyPem);
        if ($publicKey === false) {
            throw new RuntimeException('Kunci publik Passkey tidak dapat dimuat.');
        }

        $signedData = $authData . hash('sha256', $clientDataRaw, true);
        $verified = openssl_verify($signedData, $signatureRaw, $publicKey, OPENSSL_ALGO_SHA256);

        if ($verified !== 1) {
            throw new RuntimeException('Verifikasi tanda tangan kriptografis Passkey gagal.');
        }

        return [
            'sign_count' => $signCount,
        ];
    }

    private function assertClientData(
        string $clientDataRaw,
        string $expectedType,
        string $expectedChallengeB64,
        string $expectedOrigin
    ): void {
        $clientData = json_decode($clientDataRaw, true);
        if (!is_array($clientData)) {
            throw new RuntimeException('clientDataJSON bukan JSON yang valid.');
        }

        if (($clientData['type'] ?? null) !== $expectedType) {
            throw new RuntimeException('Tipe operasi WebAuthn tidak sesuai.');
        }

        $challenge = (string) ($clientData['challenge'] ?? '');
        if ($challenge === '' || !hash_equals($expectedChallengeB64, $challenge)) {
            throw new RuntimeException('Challenge WebAuthn tidak cocok.');
        }

        $origin = rtrim((string) ($clientData['origin'] ?? ''), '/');
        if ($origin === '' || !hash_equals(rtrim($expectedOrigin, '/'), $origin)) {
            throw new RuntimeException('Origin WebAuthn tidak sesuai dengan domain aplikasi.');
        }

        if (!empty($clientData['crossOrigin'])) {
            throw new RuntimeException('Operasi WebAuthn cross-origin tidak diizinkan.');
        }
    }

    private function assertRpIdAndFlags(string $authData, string $expectedRpId, bool $requireAttestedCredentialData): void
    {
        $expectedRpHash = hash('sha256', $expectedRpId, true);
        $actualRpHash = substr($authData, 0, 32);

        if (!hash_equals($expectedRpHash, $actualRpHash)) {
            throw new RuntimeException('RP ID WebAuthn tidak sesuai.');
        }

        $flags = ord($authData[32]);
        if (($flags & 0x01) === 0) {
            throw new RuntimeException('Verifikasi kehadiran pengguna (UP) gagal.');
        }

        if ($requireAttestedCredentialData && ($flags & 0x40) === 0) {
            throw new RuntimeException('Attested credential data tidak ditemukan.');
        }
    }

    /**
     * Convert a COSE key map (ES256 or RS256) into an X.509 SPKI PEM string.
     *
     * @return array{0: string, 1: int}
     */
    private function coseKeyToPem(array $cose): array
    {
        $kty = (int) ($cose[1] ?? 0);
        $alg = (int) ($cose[3] ?? 0);

        if ($kty === 2 && $alg === self::ALG_ES256) {
            $crv = (int) ($cose[-1] ?? 0);
            $x = $cose[-2] ?? null;
            $y = $cose[-3] ?? null;

            if ($crv !== 1 || !is_string($x) || !is_string($y) || strlen($x) !== 32 || strlen($y) !== 32) {
                throw new RuntimeException('Parameter kurva EC P-256 tidak valid.');
            }

            // ASN.1 DER SubjectPublicKeyInfo header for P-256 uncompressed point (0x04 || X || Y)
            $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d03010703420004') . $x . $y;
            $pem = $this->derToPem($der);

            if (openssl_pkey_get_public($pem) === false) {
                throw new RuntimeException('Kunci publik EC P-256 tidak valid untuk OpenSSL.');
            }

            return [$pem, self::ALG_ES256];
        }

        if ($kty === 3 && $alg === self::ALG_RS256) {
            $modulus = $cose[-1] ?? null;
            $exponent = $cose[-2] ?? null;

            if (!is_string($modulus) || !is_string($exponent) || $modulus === '' || $exponent === '') {
                throw new RuntimeException('Parameter kunci RSA tidak valid.');
            }

            $rsaPubKey = $this->derSequence(
                $this->derIntegerFromUnsignedBytes($modulus) . $this->derIntegerFromUnsignedBytes($exponent)
            );
            $algIdentifier = hex2bin('300d06092a864886f70d0101010500');
            $bitString = "\x03" . $this->derLength(strlen($rsaPubKey) + 1) . "\x00" . $rsaPubKey;
            $der = $this->derSequence($algIdentifier . $bitString);
            $pem = $this->derToPem($der);

            if (openssl_pkey_get_public($pem) === false) {
                throw new RuntimeException('Kunci publik RSA tidak valid untuk OpenSSL.');
            }

            return [$pem, self::ALG_RS256];
        }

        throw new RuntimeException('Algoritma Passkey tidak didukung (gunakan ES256 atau RS256).');
    }

    private function derToPem(string $der): string
    {
        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($der), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }

    private function derLength(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        $bytes = ltrim(pack('N', $length), "\x00");

        return chr(0x80 | strlen($bytes)) . $bytes;
    }

    private function derSequence(string $content): string
    {
        return "\x30" . $this->derLength(strlen($content)) . $content;
    }

    private function derIntegerFromUnsignedBytes(string $bytes): string
    {
        $trimmed = ltrim($bytes, "\x00");
        if ($trimmed === '') {
            $trimmed = "\x00";
        }
        if ((ord($trimmed[0]) & 0x80) !== 0) {
            $trimmed = "\x00" . $trimmed;
        }

        return "\x02" . $this->derLength(strlen($trimmed)) . $trimmed;
    }

    /**
     * Minimal, bounds-checked CBOR (RFC 8949) decoder for WebAuthn attestationObject & COSE keys.
     */
    private function decodeCbor(string $data, int &$offset = 0, int $depth = 0): mixed
    {
        if ($depth > self::MAX_CBOR_DEPTH) {
            throw new RuntimeException('Struktur CBOR terlalu dalam.');
        }

        $length = strlen($data);
        if ($offset >= $length) {
            throw new RuntimeException('Data CBOR terpotong.');
        }

        $initial = ord($data[$offset++]);
        $majorType = $initial >> 5;
        $additional = $initial & 0x1F;

        if ($majorType === 7) {
            return match ($additional) {
                20 => false,
                21 => true,
                22, 23 => null,
                24 => $this->consumeSimpleValue($data, $offset),
                25 => $this->skipBytesAndReturnNull($data, $offset, 2),
                26 => $this->skipBytesAndReturnNull($data, $offset, 4),
                27 => $this->skipBytesAndReturnNull($data, $offset, 8),
                default => null,
            };
        }

        $value = $this->readCborUint($data, $offset, $additional);

        return match ($majorType) {
            0 => $value,
            1 => -1 - $value,
            2, 3 => $this->readCborBytes($data, $offset, $value),
            4 => $this->readCborArray($data, $offset, $value, $depth + 1),
            5 => $this->readCborMap($data, $offset, $value, $depth + 1),
            6 => $this->decodeCbor($data, $offset, $depth + 1),
            default => throw new RuntimeException('Major type CBOR tidak dikenal.'),
        };
    }

    private function readCborUint(string $data, int &$offset, int $additional): int
    {
        if ($additional < 24) {
            return $additional;
        }

        $byteCount = match ($additional) {
            24 => 1,
            25 => 2,
            26 => 4,
            27 => 8,
            default => throw new RuntimeException('Encoding panjang CBOR tidak didukung.'),
        };

        if ($offset + $byteCount > strlen($data)) {
            throw new RuntimeException('Data CBOR tidak lengkap.');
        }

        $slice = substr($data, $offset, $byteCount);
        $offset += $byteCount;

        return match ($byteCount) {
            1 => ord($slice),
            2 => (int) unpack('n', $slice)[1],
            4 => (int) unpack('N', $slice)[1],
            8 => (int) unpack('J', $slice)[1],
        };
    }

    private function readCborBytes(string $data, int &$offset, int $byteCount): string
    {
        if ($byteCount < 0 || ($offset + $byteCount) > strlen($data)) {
            throw new RuntimeException('String/bytes CBOR melewati batas buffer.');
        }

        $slice = substr($data, $offset, $byteCount);
        $offset += $byteCount;

        return $slice;
    }

    private function readCborArray(string $data, int &$offset, int $count, int $depth): array
    {
        if ($count < 0 || $count > self::MAX_CBOR_ITEMS) {
            throw new RuntimeException('Jumlah elemen CBOR melebihi batas aman.');
        }

        $items = [];
        for ($i = 0; $i < $count; $i++) {
            $items[] = $this->decodeCbor($data, $offset, $depth);
        }

        return $items;
    }

    private function readCborMap(string $data, int &$offset, int $count, int $depth): array
    {
        if ($count < 0 || $count > self::MAX_CBOR_ITEMS) {
            throw new RuntimeException('Jumlah elemen CBOR melebihi batas aman.');
        }

        $map = [];
        for ($i = 0; $i < $count; $i++) {
            $key = $this->decodeCbor($data, $offset, $depth);
            $val = $this->decodeCbor($data, $offset, $depth);
            if (is_int($key) || is_string($key)) {
                $map[$key] = $val;
            }
        }

        return $map;
    }

    private function consumeSimpleValue(string $data, int &$offset): int
    {
        if ($offset >= strlen($data)) {
            throw new RuntimeException('Simple value CBOR terpotong.');
        }

        return ord($data[$offset++]);
    }

    private function skipBytesAndReturnNull(string $data, int &$offset, int $byteCount): mixed
    {
        if (($offset + $byteCount) > strlen($data)) {
            throw new RuntimeException('Float CBOR terpotong.');
        }
        $offset += $byteCount;

        return null;
    }
}
