<?php

namespace App\Services;

use App\Models\RegionCoordinate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class StudentDistributionMapService
{
    /**
     * Built-in coordinates for all 30 Kecamatan in Kabupaten Subang.
     * Keys are lowercase district names without "Kec." prefix.
     */
    private const BUILTIN_SUBANG_DISTRICTS = [
        'subang' => ['lat' => -6.5715, 'lng' => 107.7587, 'label' => 'Kec. Subang, Kab. Subang'],
        'pagaden' => ['lat' => -6.4712, 'lng' => 107.7958, 'label' => 'Kec. Pagaden, Kab. Subang'],
        'pagaden barat' => ['lat' => -6.4694, 'lng' => 107.7429, 'label' => 'Kec. Pagaden Barat, Kab. Subang'],
        'kalijati' => ['lat' => -6.5262, 'lng' => 107.6695, 'label' => 'Kec. Kalijati, Kab. Subang'],
        'dawuan' => ['lat' => -6.5579, 'lng' => 107.6852, 'label' => 'Kec. Dawuan, Kab. Subang'],
        'cibogo' => ['lat' => -6.5529, 'lng' => 107.8266, 'label' => 'Kec. Cibogo, Kab. Subang'],
        'cipunagara' => ['lat' => -6.4765, 'lng' => 107.8548, 'label' => 'Kec. Cipunagara, Kab. Subang'],
        'compreng' => ['lat' => -6.3894, 'lng' => 107.8685, 'label' => 'Kec. Compreng, Kab. Subang'],
        'pusakanagara' => ['lat' => -6.2837, 'lng' => 107.8825, 'label' => 'Kec. Pusakanagara, Kab. Subang'],
        'pusakajaya' => ['lat' => -6.3168, 'lng' => 107.9096, 'label' => 'Kec. Pusakajaya, Kab. Subang'],
        'pamanukan' => ['lat' => -6.2831, 'lng' => 107.8147, 'label' => 'Kec. Pamanukan, Kab. Subang'],
        'sukasari' => ['lat' => -6.2654, 'lng' => 107.7681, 'label' => 'Kec. Sukasari, Kab. Subang'],
        'legonkulon' => ['lat' => -6.2159, 'lng' => 107.7986, 'label' => 'Kec. Legonkulon, Kab. Subang'],
        'blanakan' => ['lat' => -6.2698, 'lng' => 107.6602, 'label' => 'Kec. Blanakan, Kab. Subang'],
        'ciasem' => ['lat' => -6.3186, 'lng' => 107.6901, 'label' => 'Kec. Ciasem, Kab. Subang'],
        'patokbeusi' => ['lat' => -6.3574, 'lng' => 107.6383, 'label' => 'Kec. Patokbeusi, Kab. Subang'],
        'cikaum' => ['lat' => -6.4472, 'lng' => 107.7058, 'label' => 'Kec. Cikaum, Kab. Subang'],
        'purwadadi' => ['lat' => -6.4539, 'lng' => 107.6744, 'label' => 'Kec. Purwadadi, Kab. Subang'],
        'pabuaran' => ['lat' => -6.4173, 'lng' => 107.6022, 'label' => 'Kec. Pabuaran, Kab. Subang'],
        'cipeundeuy' => ['lat' => -6.5121, 'lng' => 107.5964, 'label' => 'Kec. Cipeundeuy, Kab. Subang'],
        'jalancagak' => ['lat' => -6.6824, 'lng' => 107.7052, 'label' => 'Kec. Jalancagak, Kab. Subang'],
        'ciater' => ['lat' => -6.7379, 'lng' => 107.6512, 'label' => 'Kec. Ciater, Kab. Subang'],
        'kasomalang' => ['lat' => -6.6743, 'lng' => 107.7448, 'label' => 'Kec. Kasomalang, Kab. Subang'],
        'cisalak' => ['lat' => -6.7124, 'lng' => 107.7751, 'label' => 'Kec. Cisalak, Kab. Subang'],
        'tanjungsiang' => ['lat' => -6.7279, 'lng' => 107.8235, 'label' => 'Kec. Tanjungsiang, Kab. Subang'],
        'sagalaherang' => ['lat' => -6.6787, 'lng' => 107.6481, 'label' => 'Kec. Sagalaherang, Kab. Subang'],
        'serangpanjang' => ['lat' => -6.6472, 'lng' => 107.6191, 'label' => 'Kec. Serangpanjang, Kab. Subang'],
        'cijambe' => ['lat' => -6.6258, 'lng' => 107.7689, 'label' => 'Kec. Cijambe, Kab. Subang'],
        'binong' => ['lat' => -6.3849, 'lng' => 107.8072, 'label' => 'Kec. Binong, Kab. Subang'],
        'tambakdahan' => ['lat' => -6.3428, 'lng' => 107.8261, 'label' => 'Kec. Tambakdahan, Kab. Subang'],
    ];

    /**
     * Built-in coordinates for common neighboring districts around Kabupaten Subang.
     * Keys are lowercase district names without "Kec." prefix.
     */
    private const BUILTIN_NEIGHBORING_DISTRICTS = [
        // Kab. Indramayu
        'gantar' => ['lat' => -6.5162, 'lng' => 107.9261, 'regency' => 'Kab. Indramayu', 'label' => 'Kec. Gantar, Kab. Indramayu'],
        'anjatan' => ['lat' => -6.3446, 'lng' => 107.9686, 'regency' => 'Kab. Indramayu', 'label' => 'Kec. Anjatan, Kab. Indramayu'],
        'haurgeulis' => ['lat' => -6.4536, 'lng' => 107.9437, 'regency' => 'Kab. Indramayu', 'label' => 'Kec. Haurgeulis, Kab. Indramayu'],
        'patrol' => ['lat' => -6.3075, 'lng' => 107.9737, 'regency' => 'Kab. Indramayu', 'label' => 'Kec. Patrol, Kab. Indramayu'],
        'sukra' => ['lat' => -6.2869, 'lng' => 107.9430, 'regency' => 'Kab. Indramayu', 'label' => 'Kec. Sukra, Kab. Indramayu'],
        'kroya' => ['lat' => -6.5112, 'lng' => 108.0574, 'regency' => 'Kab. Indramayu', 'label' => 'Kec. Kroya, Kab. Indramayu'],
        'bongas' => ['lat' => -6.3955, 'lng' => 108.0279, 'regency' => 'Kab. Indramayu', 'label' => 'Kec. Bongas, Kab. Indramayu'],
        'kandanghaur' => ['lat' => -6.3389, 'lng' => 108.1112, 'regency' => 'Kab. Indramayu', 'label' => 'Kec. Kandanghaur, Kab. Indramayu'],
        'terisi' => ['lat' => -6.4847, 'lng' => 108.1489, 'regency' => 'Kab. Indramayu', 'label' => 'Kec. Terisi, Kab. Indramayu'],
        'cikedung' => ['lat' => -6.5446, 'lng' => 108.1657, 'regency' => 'Kab. Indramayu', 'label' => 'Kec. Cikedung, Kab. Indramayu'],
        'gabuswetan' => ['lat' => -6.4591, 'lng' => 108.0815, 'regency' => 'Kab. Indramayu', 'label' => 'Kec. Gabuswetan, Kab. Indramayu'],
        'losarang' => ['lat' => -6.3536, 'lng' => 108.1874, 'regency' => 'Kab. Indramayu', 'label' => 'Kec. Losarang, Kab. Indramayu'],
        'jatibarang' => ['lat' => -6.4737, 'lng' => 108.3080, 'regency' => 'Kab. Indramayu', 'label' => 'Kec. Jatibarang, Kab. Indramayu'],
        'indramayu' => ['lat' => -6.3276, 'lng' => 108.3249, 'regency' => 'Kab. Indramayu', 'label' => 'Kec. Indramayu, Kab. Indramayu'],
        // Kab. Purwakarta
        'campaka' => ['lat' => -6.5071, 'lng' => 107.5030, 'regency' => 'Kab. Purwakarta', 'label' => 'Kec. Campaka, Kab. Purwakarta'],
        'bungursari' => ['lat' => -6.4648, 'lng' => 107.4796, 'regency' => 'Kab. Purwakarta', 'label' => 'Kec. Bungursari, Kab. Purwakarta'],
        'cibatu' => ['lat' => -6.4981, 'lng' => 107.5515, 'regency' => 'Kab. Purwakarta', 'label' => 'Kec. Cibatu, Kab. Purwakarta'],
        'purwakarta' => ['lat' => -6.5569, 'lng' => 107.4433, 'regency' => 'Kab. Purwakarta', 'label' => 'Kec. Purwakarta, Kab. Purwakarta'],
        'babakancikao' => ['lat' => -6.5172, 'lng' => 107.4342, 'regency' => 'Kab. Purwakarta', 'label' => 'Kec. Babakancikao, Kab. Purwakarta'],
        'pasawahan' => ['lat' => -6.5786, 'lng' => 107.4938, 'regency' => 'Kab. Purwakarta', 'label' => 'Kec. Pasawahan, Kab. Purwakarta'],
        'wanayasa' => ['lat' => -6.6901, 'lng' => 107.5621, 'regency' => 'Kab. Purwakarta', 'label' => 'Kec. Wanayasa, Kab. Purwakarta'],
        'kiarapedes' => ['lat' => -6.6632, 'lng' => 107.5687, 'regency' => 'Kab. Purwakarta', 'label' => 'Kec. Kiarapedes, Kab. Purwakarta'],
        'bojong' => ['lat' => -6.6941, 'lng' => 107.5021, 'regency' => 'Kab. Purwakarta', 'label' => 'Kec. Bojong, Kab. Purwakarta'],
        'darangdan' => ['lat' => -6.6979, 'lng' => 107.4337, 'regency' => 'Kab. Purwakarta', 'label' => 'Kec. Darangdan, Kab. Purwakarta'],
        'plered' => ['lat' => -6.6458, 'lng' => 107.3924, 'regency' => 'Kab. Purwakarta', 'label' => 'Kec. Plered, Kab. Purwakarta'],
        'jatiluhur' => ['lat' => -6.5269, 'lng' => 107.3867, 'regency' => 'Kab. Purwakarta', 'label' => 'Kec. Jatiluhur, Kab. Purwakarta'],
        'sukatani' => ['lat' => -6.6122, 'lng' => 107.3845, 'regency' => 'Kab. Purwakarta', 'label' => 'Kec. Sukatani, Kab. Purwakarta'],
        // Kab. Karawang
        'cilamaya wetan' => ['lat' => -6.2712, 'lng' => 107.5818, 'regency' => 'Kab. Karawang', 'label' => 'Kec. Cilamaya Wetan, Kab. Karawang'],
        'cilamaya kulon' => ['lat' => -6.2564, 'lng' => 107.5297, 'regency' => 'Kab. Karawang', 'label' => 'Kec. Cilamaya Kulon, Kab. Karawang'],
        'jatisari' => ['lat' => -6.3484, 'lng' => 107.5305, 'regency' => 'Kab. Karawang', 'label' => 'Kec. Jatisari, Kab. Karawang'],
        'cikampek' => ['lat' => -6.4184, 'lng' => 107.4573, 'regency' => 'Kab. Karawang', 'label' => 'Kec. Cikampek, Kab. Karawang'],
        'kotabaru' => ['lat' => -6.4106, 'lng' => 107.4793, 'regency' => 'Kab. Karawang', 'label' => 'Kec. Kotabaru, Kab. Karawang'],
        'banyusari' => ['lat' => -6.3189, 'lng' => 107.5471, 'regency' => 'Kab. Karawang', 'label' => 'Kec. Banyusari, Kab. Karawang'],
        'karawang timur' => ['lat' => -6.3187, 'lng' => 107.3304, 'regency' => 'Kab. Karawang', 'label' => 'Kec. Karawang Timur, Kab. Karawang'],
        'karawang barat' => ['lat' => -6.3042, 'lng' => 107.2950, 'regency' => 'Kab. Karawang', 'label' => 'Kec. Karawang Barat, Kab. Karawang'],
        'telukjambe timur' => ['lat' => -6.3323, 'lng' => 107.2914, 'regency' => 'Kab. Karawang', 'label' => 'Kec. Telukjambe Timur, Kab. Karawang'],
        'telukjambe barat' => ['lat' => -6.3745, 'lng' => 107.2347, 'regency' => 'Kab. Karawang', 'label' => 'Kec. Telukjambe Barat, Kab. Karawang'],
        'klari' => ['lat' => -6.3642, 'lng' => 107.3676, 'regency' => 'Kab. Karawang', 'label' => 'Kec. Klari, Kab. Karawang'],
        'rengasdengklok' => ['lat' => -6.1566, 'lng' => 107.2974, 'regency' => 'Kab. Karawang', 'label' => 'Kec. Rengasdengklok, Kab. Karawang'],
        // Kab. Sumedang
        'buahdua' => ['lat' => -6.7376, 'lng' => 107.9437, 'regency' => 'Kab. Sumedang', 'label' => 'Kec. Buahdua, Kab. Sumedang'],
        'tanjungkerta' => ['lat' => -6.7745, 'lng' => 107.8825, 'regency' => 'Kab. Sumedang', 'label' => 'Kec. Tanjungkerta, Kab. Sumedang'],
        'tanjungmedar' => ['lat' => -6.7438, 'lng' => 107.8617, 'regency' => 'Kab. Sumedang', 'label' => 'Kec. Tanjungmedar, Kab. Sumedang'],
        'surian' => ['lat' => -6.6833, 'lng' => 107.8902, 'regency' => 'Kab. Sumedang', 'label' => 'Kec. Surian, Kab. Sumedang'],
        'conggeang' => ['lat' => -6.7429, 'lng' => 107.9885, 'regency' => 'Kab. Sumedang', 'label' => 'Kec. Conggeang, Kab. Sumedang'],
        'sumedang utara' => ['lat' => -6.8371, 'lng' => 107.9219, 'regency' => 'Kab. Sumedang', 'label' => 'Kec. Sumedang Utara, Kab. Sumedang'],
        'sumedang selatan' => ['lat' => -6.8673, 'lng' => 107.9163, 'regency' => 'Kab. Sumedang', 'label' => 'Kec. Sumedang Selatan, Kab. Sumedang'],
        'jatinangor' => ['lat' => -6.9293, 'lng' => 107.7720, 'regency' => 'Kab. Sumedang', 'label' => 'Kec. Jatinangor, Kab. Sumedang'],
        'tanjungsari' => ['lat' => -6.9061, 'lng' => 107.8047, 'regency' => 'Kab. Sumedang', 'label' => 'Kec. Tanjungsari, Kab. Sumedang'],
        // Kab. Bandung Barat
        'lembang' => ['lat' => -6.8117, 'lng' => 107.6174, 'regency' => 'Kab. Bandung Barat', 'label' => 'Kec. Lembang, Kab. Bandung Barat'],
        'cikalongwetan' => ['lat' => -6.7279, 'lng' => 107.4342, 'regency' => 'Kab. Bandung Barat', 'label' => 'Kec. Cikalongwetan, Kab. Bandung Barat'],
        'cisarua' => ['lat' => -6.8091, 'lng' => 107.5582, 'regency' => 'Kab. Bandung Barat', 'label' => 'Kec. Cisarua, Kab. Bandung Barat'],
        'padalarang' => ['lat' => -6.8424, 'lng' => 107.4796, 'regency' => 'Kab. Bandung Barat', 'label' => 'Kec. Padalarang, Kab. Bandung Barat'],
    ];

    /**
     * Common village/kelurahan aliases from Feeder addresses without "Kec."/"Kab.".
     */
    private const BUILTIN_VILLAGE_ALIASES = [
        'tanjungrasa' => ['district' => 'patokbeusi', 'regency' => 'Kab. Subang'],
    ];

    /**
     * Built-in coordinates for major West Java & Indonesian regencies/cities.
     */
    private const BUILTIN_REGENCIES = [
        'kab. subang' => ['lat' => -6.5715, 'lng' => 107.7587, 'label' => 'Kab. Subang'],
        'kab. purwakarta' => ['lat' => -6.5569, 'lng' => 107.4433, 'label' => 'Kab. Purwakarta'],
        'kab. karawang' => ['lat' => -6.3227, 'lng' => 107.3376, 'label' => 'Kab. Karawang'],
        'kab. indramayu' => ['lat' => -6.3276, 'lng' => 108.3249, 'label' => 'Kab. Indramayu'],
        'kab. sumedang' => ['lat' => -6.8586, 'lng' => 107.9212, 'label' => 'Kab. Sumedang'],
        'kab. bandung barat' => ['lat' => -6.8452, 'lng' => 107.4865, 'label' => 'Kab. Bandung Barat'],
        'kab. bandung' => ['lat' => -7.0226, 'lng' => 107.5289, 'label' => 'Kab. Bandung'],
        'kota bandung' => ['lat' => -6.9175, 'lng' => 107.6191, 'label' => 'Kota Bandung'],
        'kota cimahi' => ['lat' => -6.8722, 'lng' => 107.5425, 'label' => 'Kota Cimahi'],
        'kab. majalengka' => ['lat' => -6.8364, 'lng' => 108.2279, 'label' => 'Kab. Majalengka'],
        'kab. cirebon' => ['lat' => -6.7646, 'lng' => 108.4777, 'label' => 'Kab. Cirebon'],
        'kota cirebon' => ['lat' => -6.7320, 'lng' => 108.5523, 'label' => 'Kota Cirebon'],
        'kab. bekasi' => ['lat' => -6.2650, 'lng' => 107.1277, 'label' => 'Kab. Bekasi'],
        'kota bekasi' => ['lat' => -6.2383, 'lng' => 106.9756, 'label' => 'Kota Bekasi'],
        'kab. bogor' => ['lat' => -6.4797, 'lng' => 106.8249, 'label' => 'Kab. Bogor'],
        'kota bogor' => ['lat' => -6.5971, 'lng' => 106.8060, 'label' => 'Kota Bogor'],
        'kota depok' => ['lat' => -6.4025, 'lng' => 106.7942, 'label' => 'Kota Depok'],
        'kab. sukabumi' => ['lat' => -6.9854, 'lng' => 106.5503, 'label' => 'Kab. Sukabumi'],
        'kota sukabumi' => ['lat' => -6.9277, 'lng' => 106.9300, 'label' => 'Kota Sukabumi'],
        'kab. cianjur' => ['lat' => -6.8168, 'lng' => 107.1425, 'label' => 'Kab. Cianjur'],
        'kab. garut' => ['lat' => -7.2279, 'lng' => 107.9087, 'label' => 'Kab. Garut'],
        'kab. tasikmalaya' => ['lat' => -7.3506, 'lng' => 108.1066, 'label' => 'Kab. Tasikmalaya'],
        'kota tasikmalaya' => ['lat' => -7.3274, 'lng' => 108.2207, 'label' => 'Kota Tasikmalaya'],
        'kab. ciamis' => ['lat' => -7.3266, 'lng' => 108.3537, 'label' => 'Kab. Ciamis'],
        'kab. kuningan' => ['lat' => -6.9762, 'lng' => 108.4831, 'label' => 'Kab. Kuningan'],
        'kab. pangandaran' => ['lat' => -7.6844, 'lng' => 108.6499, 'label' => 'Kab. Pangandaran'],
        'kota banjar' => ['lat' => -7.3694, 'lng' => 108.5349, 'label' => 'Kota Banjar'],
        'jakarta pusat' => ['lat' => -6.1865, 'lng' => 106.8341, 'label' => 'Jakarta Pusat'],
        'jakarta utara' => ['lat' => -6.1384, 'lng' => 106.8639, 'label' => 'Jakarta Utara'],
        'jakarta barat' => ['lat' => -6.1674, 'lng' => 106.7637, 'label' => 'Jakarta Barat'],
        'jakarta selatan' => ['lat' => -6.2615, 'lng' => 106.8106, 'label' => 'Jakarta Selatan'],
        'jakarta timur' => ['lat' => -6.2250, 'lng' => 106.9004, 'label' => 'Jakarta Timur'],
        'dki jakarta' => ['lat' => -6.2088, 'lng' => 106.8456, 'label' => 'DKI Jakarta'],
        'kota tangerang selatan' => ['lat' => -6.2886, 'lng' => 106.7179, 'label' => 'Kota Tangerang Selatan'],
        'kota tangerang' => ['lat' => -6.1783, 'lng' => 106.6319, 'label' => 'Kota Tangerang'],
        'kab. tangerang' => ['lat' => -6.2024, 'lng' => 106.4804, 'label' => 'Kab. Tangerang'],
        'kota serang' => ['lat' => -6.1200, 'lng' => 106.1503, 'label' => 'Kota Serang'],
        'kab. serang' => ['lat' => -6.1214, 'lng' => 106.1503, 'label' => 'Kab. Serang'],
        'kab. brebes' => ['lat' => -6.8706, 'lng' => 109.0422, 'label' => 'Kab. Brebes'],
        'kab. tegal' => ['lat' => -6.9936, 'lng' => 109.1261, 'label' => 'Kab. Tegal'],
        'kota semarang' => ['lat' => -6.9667, 'lng' => 110.4167, 'label' => 'Kota Semarang'],
        'kota yogyakarta' => ['lat' => -7.7956, 'lng' => 110.3695, 'label' => 'Kota Yogyakarta'],
        'kota surabaya' => ['lat' => -7.2575, 'lng' => 112.7521, 'label' => 'Kota Surabaya'],
        'kota medan' => ['lat' => 3.5952, 'lng' => 98.6722, 'label' => 'Kota Medan'],
        'kota palembang' => ['lat' => -2.9761, 'lng' => 104.7754, 'label' => 'Kota Palembang'],
        'kota bandar lampung' => ['lat' => -5.3971, 'lng' => 105.2668, 'label' => 'Kota Bandar Lampung'],
        'kota pekanbaru' => ['lat' => 0.5071, 'lng' => 101.4478, 'label' => 'Kota Pekanbaru'],
        'kota padang' => ['lat' => -0.9471, 'lng' => 100.4172, 'label' => 'Kota Padang'],
        'kota denpasar' => ['lat' => -8.6705, 'lng' => 115.2126, 'label' => 'Kota Denpasar'],
        'kota makassar' => ['lat' => -5.1477, 'lng' => 119.4327, 'label' => 'Kota Makassar'],
        'kota balikpapan' => ['lat' => -1.2379, 'lng' => 116.8529, 'label' => 'Kota Balikpapan'],
        'kota samarinda' => ['lat' => -0.5022, 'lng' => 117.1536, 'label' => 'Kota Samarinda'],
        'kota banjarmasin' => ['lat' => -3.3194, 'lng' => 114.5908, 'label' => 'Kota Banjarmasin'],
    ];

    /**
     * Parse a student's address into a normalized region descriptor.
     *
     * @return array{key: string, label: string, district: ?string, regency: ?string, is_subang: bool}|null
     */
    public function parseRegion(?string $address): ?array
    {
        $raw = trim((string) preg_replace('/\s+/', ' ', (string) $address));
        if ($raw === '' || $raw === '-') {
            return null;
        }

        // Remove common noise: postal codes, RT/RW, Prov. ..., placeholder strings
        $cleaned = preg_replace('/\bRT\s*\d+\s*\/\s*RW\s*\d+\b/i', '', $raw);
        $cleaned = preg_replace('/\bProv(?:insi)?\.?\s+[A-Za-z\s]+/i', '', (string) $cleaned);
        $cleaned = preg_replace('/\b(?:tidak ada|belum diisi|null)\b/i', '', (string) $cleaned);
        $cleaned = preg_replace('/\b\d{5}\b/', '', (string) $cleaned);
        $cleaned = trim((string) preg_replace('/\s+/', ' ', (string) $cleaned), " \t\n\r\0\x0B,.-");

        $district = null;
        $regency = null;

        // Split by comma or " - " to inspect structured segments (Neo Feeder format)
        $segments = preg_split('/\s*(?:,| - )\s*/', $cleaned) ?: [];
        foreach ($segments as $segment) {
            $segment = trim($segment);
            if ($segment === '') {
                continue;
            }

            if ($district === null && preg_match('/^(?:kecamatan|kec\.?)\s+(.+)$/i', $segment, $m)) {
                $district = $this->normalizeRegionPart($m[1]);
                continue;
            }

            if ($regency === null && preg_match('/^(?:kabupaten|kab\.?)\s+(.+)$/i', $segment, $m)) {
                $regency = 'Kab. ' . $this->normalizeRegionPart($m[1]);
                continue;
            }

            if ($regency === null && preg_match('/^kota\s+(.+)$/i', $segment, $m)) {
                $regency = 'Kota ' . $this->normalizeRegionPart($m[1]);
                continue;
            }
        }

        $lower = mb_strtolower($cleaned);

        // Fallback: match known regency/city names in free-text addresses (longer keys first)
        if ($regency === null) {
            $regencyKeys = array_keys(self::BUILTIN_REGENCIES);
            usort($regencyKeys, fn ($a, $b) => strlen($b) <=> strlen($a));

            foreach ($regencyKeys as $regKey) {
                $shortName = preg_replace('/^(?:kab\.|kota)\s+/', '', $regKey);
                if (str_contains($lower, $regKey) || ($shortName !== '' && preg_match('/\b' . preg_quote($shortName, '/') . '\b/i', $lower))) {
                    $regency = self::BUILTIN_REGENCIES[$regKey]['label'];
                    break;
                }
            }
        }

        // Infer regency when structured "Kec. X" was matched without a regency segment
        if ($district !== null && $regency === null) {
            $distKey = mb_strtolower($district);
            if (isset(self::BUILTIN_SUBANG_DISTRICTS[$distKey])) {
                $regency = 'Kab. Subang';
            } elseif (isset(self::BUILTIN_NEIGHBORING_DISTRICTS[$distKey])) {
                $regency = self::BUILTIN_NEIGHBORING_DISTRICTS[$distKey]['regency'];
            }
        }

        // Fallback: match known Subang districts in free-text addresses (longer names first)
        if ($district === null) {
            $districtKeys = array_keys(self::BUILTIN_SUBANG_DISTRICTS);
            usort($districtKeys, fn ($a, $b) => strlen($b) <=> strlen($a));

            foreach ($districtKeys as $distKey) {
                if (preg_match('/\b' . preg_quote($distKey, '/') . '\b/i', $lower)) {
                    $district = $this->normalizeRegionPart($distKey);
                    if ($regency === null) {
                        $regency = 'Kab. Subang';
                    }
                    break;
                }
            }
        }

        // Fallback: match known neighboring districts in free-text addresses (longer names first)
        if ($district === null) {
            $neighborKeys = array_keys(self::BUILTIN_NEIGHBORING_DISTRICTS);
            usort($neighborKeys, fn ($a, $b) => strlen($b) <=> strlen($a));

            foreach ($neighborKeys as $distKey) {
                if (preg_match('/\b' . preg_quote($distKey, '/') . '\b/i', $lower)) {
                    $district = $this->normalizeRegionPart($distKey);
                    if ($regency === null) {
                        $regency = self::BUILTIN_NEIGHBORING_DISTRICTS[$distKey]['regency'];
                    }
                    break;
                }
            }
        }

        // Fallback: match known village aliases (e.g. Feeder addresses with village only)
        if ($district === null) {
            foreach (self::BUILTIN_VILLAGE_ALIASES as $village => $target) {
                if (preg_match('/\b' . preg_quote($village, '/') . '\b/i', $lower)) {
                    $district = $this->normalizeRegionPart($target['district']);
                    if ($regency === null) {
                        $regency = $target['regency'];
                    }
                    break;
                }
            }
        }

        if ($district === null && $regency === null) {
            return null;
        }

        $isSubang = $regency !== null && str_contains(mb_strtolower($regency), 'subang');

        if ($district !== null && $regency !== null) {
            $label = 'Kec. ' . $district . ', ' . $regency;
            $key = mb_strtolower('kec. ' . $district . ', ' . $regency);
        } elseif ($district !== null) {
            $label = 'Kec. ' . $district;
            $key = mb_strtolower($label);
        } else {
            $label = $regency;
            $key = mb_strtolower($regency);
        }

        return [
            'key' => $key,
            'label' => $label,
            'district' => $district,
            'regency' => $regency,
            'is_subang' => $isSubang,
        ];
    }

    /**
     * Aggregate student distribution data for the interactive map.
     *
     * @param  Collection<int, \App\Models\User>  $students
     */
    public function buildMapData(Collection $students): array
    {
        $cachedCoords = RegionCoordinate::all()->keyBy('region_key');

        $totalStudents = $students->count();
        $withAddress = 0;
        $mappedStudents = 0;
        $subangCount = 0;
        $outsideSubangCount = 0;

        $regions = [];
        $unmappedStudents = [];
        $noAddressStudents = [];
        $unmappedKeys = [];

        foreach ($students as $student) {
            $address = trim((string) ($student->address ?? ''));
            if ($address === '' || $address === '-') {
                $noAddressStudents[] = $this->formatStudentItem($student, null);
                continue;
            }

            $withAddress++;
            $parsed = $this->parseRegion($address);
            if ($parsed === null) {
                $unmappedStudents[] = $this->formatStudentItem($student, $address);
                continue;
            }

            $coords = $this->resolveCoordinates($parsed, $cachedCoords);
            if ($coords === null) {
                $unmappedKeys[$parsed['key']] = true;
                $unmappedStudents[] = $this->formatStudentItem($student, $parsed['label']);
                continue;
            }

            $mappedStudents++;
            if ($parsed['is_subang']) {
                $subangCount++;
            } else {
                $outsideSubangCount++;
            }

            $key = $coords['group_key'];
            if (! isset($regions[$key])) {
                $regions[$key] = [
                    'key' => $key,
                    'label' => $coords['label'],
                    'district' => $parsed['district'],
                    'regency' => $parsed['regency'],
                    'lat' => $coords['lat'],
                    'lng' => $coords['lng'],
                    'is_subang' => $parsed['is_subang'],
                    'count' => 0,
                    'percentage' => 0.0,
                    'cohorts' => [],
                    'study_programs' => [],
                    'students' => [],
                ];
            }

            $regions[$key]['count']++;

            $year = $student->entry_year ? (string) $student->entry_year : 'Lainnya';
            $regions[$key]['cohorts'][$year] = ($regions[$key]['cohorts'][$year] ?? 0) + 1;

            $prodi = $student->study_program ?: 'Tidak Diketahui';
            $regions[$key]['study_programs'][$prodi] = ($regions[$key]['study_programs'][$prodi] ?? 0) + 1;

            $regions[$key]['students'][] = $this->formatStudentItem($student, $parsed['label']);
        }

        // Compute percentages and sort cohorts & region ranking
        $regionList = array_values(array_map(function (array $region) use ($mappedStudents) {
            $region['percentage'] = $mappedStudents > 0
                ? round(($region['count'] / $mappedStudents) * 100, 1)
                : 0.0;

            krsort($region['cohorts']);
            arsort($region['study_programs']);
            usort($region['students'], fn ($a, $b) => strcmp($a['name'], $b['name']));

            return $region;
        }, $regions));

        usort($regionList, function (array $a, array $b) {
            if ($a['count'] !== $b['count']) {
                return $b['count'] <=> $a['count'];
            }

            return strcmp($a['label'], $b['label']);
        });

        return [
            'summary' => [
                'total_students' => $totalStudents,
                'with_address' => $withAddress,
                'no_address' => count($noAddressStudents),
                'mapped_students' => $mappedStudents,
                'unmapped_students' => count($unmappedStudents),
                'unique_regions' => count($regionList),
                'subang_count' => $subangCount,
                'outside_subang_count' => $outsideSubangCount,
            ],
            'regions' => $regionList,
            'unmapped_students' => $unmappedStudents,
            'no_address_students' => $noAddressStudents,
            'unmapped_region_count' => count($unmappedKeys),
        ];
    }

    /**
     * Geocode unmapped parsed regions via OpenStreetMap Nominatim and cache results.
     *
     * @param  Collection<int, \App\Models\User>  $students
     */
    public function geocodeMissingRegions(Collection $students, int $limit = 15): array
    {
        $cachedCoords = RegionCoordinate::all()->keyBy('region_key');
        $candidates = [];

        foreach ($students as $student) {
            $parsed = $this->parseRegion($student->address ?? null);
            if ($parsed === null) {
                continue;
            }

            if ($this->resolveCoordinates($parsed, $cachedCoords) !== null) {
                continue;
            }

            $cached = $cachedCoords->get($parsed['key']);
            if ($cached && $cached->source === 'not_found' && $cached->geocoded_at && $cached->geocoded_at->gt(now()->subDays(7))) {
                continue;
            }

            $candidates[$parsed['key']] = $parsed;
        }

        $totalCandidates = count($candidates);
        $batch = array_slice($candidates, 0, $limit, true);

        $processed = 0;
        $resolved = 0;
        $failed = 0;

        foreach ($batch as $key => $parsed) {
            if ($processed > 0 && ! app()->runningUnitTests()) {
                sleep(1);
            }
            $processed++;

            if ($parsed['district'] && $parsed['regency']) {
                $query = "Kecamatan {$parsed['district']}, {$parsed['regency']}, Indonesia";
            } elseif ($parsed['district']) {
                $query = "Kecamatan {$parsed['district']}, Indonesia";
            } else {
                $query = ($parsed['regency'] ?? $parsed['label']) . ', Indonesia';
            }

            try {
                $response = Http::withHeaders([
                    'User-Agent' => 'SIBIMA-UNSUB/1.0 (Academic Advising Distribution Map)',
                ])->timeout(8)->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $query,
                    'format' => 'json',
                    'limit' => 1,
                    'countrycodes' => 'id',
                ]);

                if ($response->successful()) {
                    $first = $response->json('0');
                    if (is_array($first) && isset($first['lat'], $first['lon'])) {
                        RegionCoordinate::updateOrCreate(
                            ['region_key' => $key],
                            [
                                'label' => $parsed['label'],
                                'district' => $parsed['district'],
                                'regency' => $parsed['regency'],
                                'latitude' => (float) $first['lat'],
                                'longitude' => (float) $first['lon'],
                                'source' => 'nominatim',
                                'geocoded_at' => now(),
                            ]
                        );
                        $resolved++;
                        continue;
                    }
                }
            } catch (\Throwable $e) {
                // Fall through to mark as not_found for cooldown
            }

            RegionCoordinate::updateOrCreate(
                ['region_key' => $key],
                [
                    'label' => $parsed['label'],
                    'district' => $parsed['district'],
                    'regency' => $parsed['regency'],
                    'latitude' => null,
                    'longitude' => null,
                    'source' => 'not_found',
                    'geocoded_at' => now(),
                ]
            );
            $failed++;
        }

        return [
            'processed' => $processed,
            'resolved' => $resolved,
            'failed' => $failed,
            'remaining' => max(0, $totalCandidates - $processed),
        ];
    }

    /**
     * Resolve lat/lng from cached DB coordinates first, then built-in dictionary.
     *
     * @param  array{key: string, label: string, district: ?string, regency: ?string, is_subang: bool}  $parsed
     * @param  Collection<string, RegionCoordinate>  $cachedCoords
     * @return array{group_key: string, label: string, lat: float, lng: float}|null
     */
    private function resolveCoordinates(array $parsed, Collection $cachedCoords): ?array
    {
        $cached = $cachedCoords->get($parsed['key']);
        if ($cached && $cached->latitude !== null && $cached->longitude !== null) {
            return [
                'group_key' => $parsed['key'],
                'label' => $cached->label ?: $parsed['label'],
                'lat' => (float) $cached->latitude,
                'lng' => (float) $cached->longitude,
            ];
        }

        if ($parsed['is_subang'] && $parsed['district'] !== null) {
            $distKey = mb_strtolower($parsed['district']);
            if (isset(self::BUILTIN_SUBANG_DISTRICTS[$distKey])) {
                $entry = self::BUILTIN_SUBANG_DISTRICTS[$distKey];

                return [
                    'group_key' => $parsed['key'],
                    'label' => $entry['label'],
                    'lat' => $entry['lat'],
                    'lng' => $entry['lng'],
                ];
            }
        }

        if ($parsed['district'] !== null) {
            $distKey = mb_strtolower($parsed['district']);
            if (isset(self::BUILTIN_NEIGHBORING_DISTRICTS[$distKey])) {
                $entry = self::BUILTIN_NEIGHBORING_DISTRICTS[$distKey];

                return [
                    'group_key' => $parsed['key'],
                    'label' => $entry['label'],
                    'lat' => $entry['lat'],
                    'lng' => $entry['lng'],
                ];
            }
        }

        if ($parsed['regency'] !== null) {
            $regKey = mb_strtolower($parsed['regency']);
            if (isset(self::BUILTIN_REGENCIES[$regKey])) {
                $entry = self::BUILTIN_REGENCIES[$regKey];

                // Group non-Subang regency fallback by regency if district isn't geocoded yet,
                // unless it's a Subang district that wasn't matched above.
                return [
                    'group_key' => $parsed['is_subang'] ? 'kab. subang' : $regKey,
                    'label' => $entry['label'],
                    'lat' => $entry['lat'],
                    'lng' => $entry['lng'],
                ];
            }
        }

        return null;
    }

    private function normalizeRegionPart(string $value): string
    {
        $value = trim((string) preg_replace('/\s+/', ' ', $value), " \t\n\r\0\x0B.,-");

        return mb_convert_case(mb_strtolower($value), MB_CASE_TITLE, 'UTF-8');
    }

    private function formatStudentItem($student, ?string $regionLabel): array
    {
        return [
            'id' => $student->id,
            'name' => $student->name,
            'identifier' => $student->identifier ?? '-',
            'study_program' => $student->study_program ?? '-',
            'entry_year' => $student->entry_year,
            'region_label' => $regionLabel,
        ];
    }
}
