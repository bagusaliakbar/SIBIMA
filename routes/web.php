<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('throttle:30,1')->group(function () {
    Route::get('/verify-signature/{token}', [App\Http\Controllers\SignatureController::class, 'verify'])->name('signature.verify');
    Route::get('/verify/document/{token}', [App\Http\Controllers\DocumentVerificationController::class, 'verify'])->name('document.verify');
    Route::get('/verify/skl/{token}', [App\Http\Controllers\GraduationController::class, 'verifySkl'])->name('skl.verify');
    Route::get('/verify/sk-pembimbing/{token}', [App\Http\Controllers\AdvisorDecreeController::class, 'verify'])->name('sk-pembimbing.verify');
    Route::get('/verify/perwalian/{token}', [App\Http\Controllers\PerwalianController::class, 'verifyCard'])->name('perwalian.verify');
    Route::get('/verify/sertifikat-mbkm/{token}', [App\Http\Controllers\MbkmController::class, 'verifyCertificate'])->name('mbkm.certificate.verify');
});
Route::get('/faq', [App\Http\Controllers\FaqController::class, 'index'])->name('faqs.index');
Route::get('/survei-pengguna-lulusan', [App\Http\Controllers\TracerStudyController::class, 'publicEmployerSurveyForm'])->name('tracer-study.employer-survey.public');
Route::post('/survei-pengguna-lulusan', [App\Http\Controllers\TracerStudyController::class, 'submitPublicEmployerSurvey'])
    ->middleware('throttle:10,1')
    ->name('tracer-study.employer-survey.submit');
Route::get('/survei-kepuasan/{category}', [App\Http\Controllers\TracerStudyController::class, 'publicCategorySurveyForm'])
    ->whereIn('category', ['tendik', 'mitra', 'pengguna_lulusan'])
    ->name('tracer-study.satisfaction.public');
Route::post('/survei-kepuasan/{category}', [App\Http\Controllers\TracerStudyController::class, 'submitPublicCategorySurvey'])
    ->whereIn('category', ['tendik', 'mitra', 'pengguna_lulusan'])
    ->middleware('throttle:10,1')
    ->name('tracer-study.satisfaction.public.submit');
Route::get('/tracer-study-publik', [App\Http\Controllers\TracerStudyController::class, 'publicQuestionnaireForm'])->name('tracer-study.public.form');
Route::get('/tracer-study-publik/cek-npm', [App\Http\Controllers\TracerStudyController::class, 'lookupPublicNim'])
    ->middleware('throttle:15,1')
    ->name('tracer-study.public.lookup');
Route::post('/tracer-study-publik', [App\Http\Controllers\TracerStudyController::class, 'submitPublicQuestionnaire'])
    ->middleware('throttle:10,1')
    ->name('tracer-study.public.submit');
Route::get('/akses/{secret}', [App\Http\Controllers\MaintenanceModeController::class, 'bypass'])
    ->middleware('throttle:10,1')
    ->name('maintenance.bypass');

Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    // Portal Modul Terpadu & Workspace Perwalian / MBKM
    Route::get('/portal', [App\Http\Controllers\PortalController::class, 'index'])->name('portal.index');
    Route::get('/portal/switch/{module}', [App\Http\Controllers\PortalController::class, 'switch'])->name('portal.switch');
    Route::get('/perwalian', [App\Http\Controllers\PerwalianController::class, 'index'])->name('perwalian.index');
    Route::get('/perwalian/mahasiswa', [App\Http\Controllers\PerwalianController::class, 'students'])->name('perwalian.students.index');
    Route::get('/perwalian/mahasiswa/{student}/krs-history', [App\Http\Controllers\PerwalianController::class, 'studentKrsHistory'])->name('perwalian.students.krs-history');
    Route::post('/perwalian/mahasiswa/{student}/sync-krs-history', [App\Http\Controllers\PerwalianController::class, 'syncStudentKrsHistory'])->name('perwalian.students.sync-krs-history');
    Route::get('/perwalian/riwayat-akademik', [App\Http\Controllers\PerwalianController::class, 'academicHistory'])->name('perwalian.academic-history');
    Route::get('/perwalian/riwayat', [App\Http\Controllers\PerwalianController::class, 'history'])->name('perwalian.history.index');
    Route::get('/perwalian/schedule', [App\Http\Controllers\PerwalianAdminController::class, 'schedule'])->name('perwalian.schedule.index');
    Route::post('/perwalian/schedule/slots/{schedule}/notes', [App\Http\Controllers\PerwalianAdminController::class, 'storeScheduleNote'])->name('perwalian.schedule.slots.notes.store');
    Route::get('/perwalian/export/excel', [App\Http\Controllers\PerwalianController::class, 'exportExcel'])->name('perwalian.export.excel');
    Route::get('/perwalian/export/pdf', [App\Http\Controllers\PerwalianController::class, 'exportPdf'])->name('perwalian.export.pdf');
    Route::post('/perwalian/sessions', [App\Http\Controllers\PerwalianController::class, 'storeSession'])->name('perwalian.sessions.store');
    Route::put('/perwalian/sessions/{session}', [App\Http\Controllers\PerwalianController::class, 'updateSession'])->name('perwalian.sessions.update');
    Route::delete('/perwalian/sessions/{session}', [App\Http\Controllers\PerwalianController::class, 'destroySession'])->name('perwalian.sessions.destroy');
    Route::post('/perwalian/sessions/{session}/review', [App\Http\Controllers\PerwalianController::class, 'reviewSession'])->name('perwalian.sessions.review');
    Route::get('/perwalian/kartu-kendali/{student?}', [App\Http\Controllers\PerwalianController::class, 'printControlCard'])->name('perwalian.control-card');
    Route::post('/perwalian/absensi/mark', [App\Http\Controllers\PerwalianAttendanceController::class, 'mark'])->name('perwalian.attendance.mark');
    Route::post('/perwalian/absensi/session/open', [App\Http\Controllers\PerwalianAttendanceController::class, 'openQrSession'])->name('perwalian.attendance.session.open');
    Route::get('/perwalian/absensi/session/{attendanceSession}/status', [App\Http\Controllers\PerwalianAttendanceController::class, 'sessionStatus'])->name('perwalian.attendance.session.status');
    Route::post('/perwalian/absensi/session/{attendanceSession}/close', [App\Http\Controllers\PerwalianAttendanceController::class, 'closeQrSession'])->name('perwalian.attendance.session.close');
    Route::post('/perwalian/absensi/check-in', [App\Http\Controllers\PerwalianAttendanceController::class, 'studentCheckIn'])->name('perwalian.attendance.check-in');
    Route::get('/perwalian/absensi/scan/{token}', [App\Http\Controllers\PerwalianAttendanceController::class, 'studentScanCheckIn'])->name('perwalian.attendance.scan');
    Route::get('/perwalian/absensi/pdf', [App\Http\Controllers\PerwalianAttendanceController::class, 'printAttendancePdf'])->name('perwalian.attendance.pdf');
    Route::get('/perwalian/peta-sebaran', [App\Http\Controllers\PerwalianMapController::class, 'index'])->name('perwalian.map.index');
    Route::post('/perwalian/peta-sebaran/geocode', [App\Http\Controllers\PerwalianMapController::class, 'geocode'])->name('perwalian.map.geocode');
    Route::get('/perwalian/grafik', [App\Http\Controllers\PerwalianAnalyticsController::class, 'index'])->name('perwalian.analytics.index');
    Route::get('/mbkm', [App\Http\Controllers\MbkmController::class, 'index'])->name('mbkm.index');
    Route::get('/mbkm/mahasiswa', [App\Http\Controllers\MbkmController::class, 'students'])->name('mbkm.students.index');
    Route::get('/mbkm/bimbingan', [App\Http\Controllers\MbkmMentoringController::class, 'index'])->name('mbkm.mentoring.index');
    Route::post('/mbkm/bimbingan', [App\Http\Controllers\MbkmMentoringController::class, 'store'])->name('mbkm.mentoring.store');
    Route::put('/mbkm/bimbingan/{session}/notes', [App\Http\Controllers\MbkmMentoringController::class, 'updateNotes'])->name('mbkm.mentoring.notes');
    Route::post('/mbkm/bimbingan/{session}/review', [App\Http\Controllers\MbkmMentoringController::class, 'review'])->name('mbkm.mentoring.review');
    Route::delete('/mbkm/bimbingan/{session}', [App\Http\Controllers\MbkmMentoringController::class, 'destroy'])->name('mbkm.mentoring.destroy');
    Route::get('/mbkm/registrations/{registration}/mentoring-pdf', [App\Http\Controllers\MbkmMentoringController::class, 'printPdf'])->name('mbkm.mentoring.pdf');
    Route::get('/mbkm/seminar', [App\Http\Controllers\MbkmSeminarController::class, 'index'])->name('mbkm.seminars.index');
    Route::post('/mbkm/seminar', [App\Http\Controllers\MbkmSeminarController::class, 'store'])->name('mbkm.seminars.store');
    Route::get('/mbkm/seminar/import-template', [App\Http\Controllers\MbkmSeminarController::class, 'downloadImportTemplate'])->name('mbkm.seminars.import-template');
    Route::post('/mbkm/seminar/import', [App\Http\Controllers\MbkmSeminarController::class, 'importExcel'])->name('mbkm.seminars.import');
    Route::put('/mbkm/seminar/{seminar}', [App\Http\Controllers\MbkmSeminarController::class, 'update'])->name('mbkm.seminars.update');
    Route::post('/mbkm/seminar/{seminar}/presentation', [App\Http\Controllers\MbkmSeminarController::class, 'submitPresentation'])->name('mbkm.seminars.presentation');
    Route::post('/mbkm/seminar/{seminar}/evaluate', [App\Http\Controllers\MbkmSeminarController::class, 'evaluate'])->name('mbkm.seminars.evaluate');
    Route::delete('/mbkm/seminar/{seminar}', [App\Http\Controllers\MbkmSeminarController::class, 'destroy'])->name('mbkm.seminars.destroy');
    Route::get('/mbkm/seminar/schedule-pdf', [App\Http\Controllers\MbkmSeminarController::class, 'printSchedulePdf'])->name('mbkm.seminars.schedule-pdf');
    Route::get('/mbkm/seminar/{seminar}/berita-acara-pdf', [App\Http\Controllers\MbkmSeminarController::class, 'printBeritaAcaraPdf'])->name('mbkm.seminars.berita-acara-pdf');
    Route::get('/mbkm/daftar', [App\Http\Controllers\MbkmController::class, 'create'])->name('mbkm.create');
    Route::post('/mbkm/registrations', [App\Http\Controllers\MbkmController::class, 'store'])->name('mbkm.registrations.store');
    Route::get('/mbkm/registrations/{registration}', [App\Http\Controllers\MbkmController::class, 'show'])->name('mbkm.registrations.show');
    Route::put('/mbkm/registrations/{registration}', [App\Http\Controllers\MbkmController::class, 'update'])->name('mbkm.registrations.update');
    Route::post('/mbkm/registrations/{registration}/review', [App\Http\Controllers\MbkmController::class, 'review'])->name('mbkm.registrations.review');
    Route::post('/mbkm/registrations/{registration}/logbooks', [App\Http\Controllers\MbkmController::class, 'storeLogbook'])->name('mbkm.logbooks.store');
    Route::get('/mbkm/logbooks', [App\Http\Controllers\MbkmController::class, 'logbooks'])
        ->middleware('role:admin,kaprodi')
        ->name('mbkm.logbooks.index');
    Route::get('/mbkm/logbooks/import-template', [App\Http\Controllers\MbkmPhase2Controller::class, 'downloadLogbookImportTemplate'])->name('mbkm.logbooks.import-template');
    Route::post('/mbkm/registrations/{registration}/logbooks/import', [App\Http\Controllers\MbkmPhase2Controller::class, 'importLogbooks'])->name('mbkm.logbooks.import');
    Route::delete('/mbkm/registrations/{registration}/logbooks', [App\Http\Controllers\MbkmPhase2Controller::class, 'clearLogbooks'])->name('mbkm.logbooks.clear');
    Route::delete('/mbkm/logbooks/{logbook}', [App\Http\Controllers\MbkmPhase2Controller::class, 'destroyLogbook'])->name('mbkm.logbooks.destroy');
    Route::put('/mbkm/logbooks/{logbook}', [App\Http\Controllers\MbkmController::class, 'updateLogbook'])->name('mbkm.logbooks.update');
    Route::post('/mbkm/logbooks/{logbook}/review', [App\Http\Controllers\MbkmController::class, 'reviewLogbook'])->name('mbkm.logbooks.review');
    Route::post('/mbkm/logbooks/bulk-unapprove', [App\Http\Controllers\MbkmController::class, 'bulkUnapproveLogbooks'])
        ->middleware('role:admin,kaprodi')
        ->name('mbkm.logbooks.bulk-unapprove');
    Route::post('/mbkm/registrations/{registration}/final-submission', [App\Http\Controllers\MbkmController::class, 'submitFinal'])->name('mbkm.registrations.final-submission');
    Route::post('/mbkm/registrations/{registration}/evaluate', [App\Http\Controllers\MbkmController::class, 'evaluate'])->name('mbkm.registrations.evaluate');
    Route::post('/mbkm/registrations/{registration}/reset-evaluation', [App\Http\Controllers\MbkmController::class, 'resetEvaluation'])
        ->middleware('role:admin,kaprodi')
        ->name('mbkm.registrations.reset-evaluation');
    Route::post('/mbkm/registrations/{registration}/conversions', [App\Http\Controllers\MbkmController::class, 'storeConversion'])->name('mbkm.conversions.store');
    Route::put('/mbkm/conversions/{conversion}', [App\Http\Controllers\MbkmController::class, 'updateConversion'])
        ->middleware('role:admin,kaprodi')
        ->name('mbkm.conversions.update');
    Route::delete('/mbkm/conversions/{conversion}', [App\Http\Controllers\MbkmController::class, 'destroyConversion'])->name('mbkm.conversions.destroy');
    Route::get('/mbkm/registrations/{registration}/conversion-pdf', [App\Http\Controllers\MbkmController::class, 'printConversionPdf'])->name('mbkm.registrations.conversion-pdf');
    Route::get('/mbkm/registrations/{registration}/certificate-pdf', [App\Http\Controllers\MbkmController::class, 'printCertificatePdf'])->name('mbkm.registrations.certificate-pdf');
    Route::get('/mbkm/registrations/{registration}/mitra-evaluation-pdf', [App\Http\Controllers\MbkmController::class, 'printMitraEvaluationPdf'])->name('mbkm.registrations.mitra-evaluation-pdf');
    Route::get('/mbkm/absensi', [App\Http\Controllers\MbkmAttendanceController::class, 'monitor'])->name('mbkm.attendances.index');
    Route::get('/mbkm/absensi/export-excel', [App\Http\Controllers\MbkmAttendanceController::class, 'exportExcel'])->name('mbkm.attendances.export');
    Route::post('/mbkm/registrations/bulk-complete', [App\Http\Controllers\MbkmController::class, 'bulkComplete'])
        ->middleware('role:admin,kaprodi')
        ->name('mbkm.registrations.bulk-complete');
    Route::get('/mbkm/registrations/{registration}/attendance-pdf', [App\Http\Controllers\MbkmAttendanceController::class, 'printAttendancePdf'])->name('mbkm.registrations.attendance-pdf');
    Route::post('/mbkm/registrations/{registration}/attendance/check-in', [App\Http\Controllers\MbkmAttendanceController::class, 'checkIn'])->name('mbkm.attendance.check-in');
    Route::post('/mbkm/registrations/{registration}/attendance/check-out', [App\Http\Controllers\MbkmAttendanceController::class, 'checkOut'])->name('mbkm.attendance.check-out');
    Route::post('/mbkm/registrations/{registration}/attendance-mode', [App\Http\Controllers\MbkmAttendanceController::class, 'updateAttendanceMode'])->name('mbkm.attendance.mode');
    Route::get('/mbkm/attendances/{attendance}/file/{type}', [App\Http\Controllers\MbkmAttendanceController::class, 'viewFile'])
        ->whereIn('type', ['check-in', 'check-out', 'proof'])
        ->name('mbkm.attendance.file');
    Route::post('/mbkm/attendances/{attendance}/verify', [App\Http\Controllers\MbkmAttendanceController::class, 'verify'])->name('mbkm.attendance.verify');
    Route::delete('/mbkm/attendances/{attendance}', [App\Http\Controllers\MbkmAttendanceController::class, 'destroy'])->name('mbkm.attendance.destroy');
    Route::post('/mbkm/registrations/{registration}/attendance/sync-logbooks', [App\Http\Controllers\MbkmAttendanceController::class, 'syncFromLogbooks'])->name('mbkm.attendance.sync-logbooks');
    Route::get('/mbkm/registrations/{registration}/logbook-pdf', [App\Http\Controllers\MbkmController::class, 'printLogbookPdf'])->name('mbkm.registrations.logbook-pdf');
    Route::get('/mbkm/mitra', [App\Http\Controllers\MbkmPhase2Controller::class, 'partners'])->name('mbkm.partners.index');
    Route::post('/mbkm/mitra', [App\Http\Controllers\MbkmPhase2Controller::class, 'storePartner'])->name('mbkm.partners.store');
    Route::post('/mbkm/mitra/sync-fasilkom', [App\Http\Controllers\MbkmPhase2Controller::class, 'syncPartnersFromFasilkom'])->name('mbkm.partners.sync-fasilkom');
    Route::put('/mbkm/mitra/{partner}', [App\Http\Controllers\MbkmPhase2Controller::class, 'updatePartner'])->name('mbkm.partners.update');
    Route::delete('/mbkm/mitra/{partner}', [App\Http\Controllers\MbkmPhase2Controller::class, 'destroyPartner'])->name('mbkm.partners.destroy');
    Route::get('/mbkm/grafik', [App\Http\Controllers\MbkmPhase2Controller::class, 'analytics'])->name('mbkm.analytics.index');
    Route::get('/mbkm/export/excel', [App\Http\Controllers\MbkmPhase2Controller::class, 'exportExcel'])->name('mbkm.export.excel');
    Route::get('/mbkm/export/conversions-excel', [App\Http\Controllers\MbkmPhase2Controller::class, 'exportConversionsExcel'])->name('mbkm.export.conversions-excel');
    Route::get('/mbkm/export/pdf', [App\Http\Controllers\MbkmPhase2Controller::class, 'exportPdf'])->name('mbkm.export.pdf');
    Route::get('/mbkm/import/template', [App\Http\Controllers\MbkmPhase2Controller::class, 'downloadImportTemplate'])->name('mbkm.import.template');
    Route::post('/mbkm/import', [App\Http\Controllers\MbkmPhase2Controller::class, 'importExcel'])->name('mbkm.import.store');
    Route::post('/mbkm/remind-overdue-logbooks', [App\Http\Controllers\MbkmPhase2Controller::class, 'remindOverdueLogbooks'])->name('mbkm.logbooks.remind-overdue');

    // Modul Bimbingan Capstone Project (Semester 6 + Data Lama Sem > 6)
    Route::get('/capstone', [App\Http\Controllers\CapstoneProjectController::class, 'index'])->name('capstone.index');
    Route::get('/capstone/minat-peran', [App\Http\Controllers\CapstoneProjectController::class, 'roleInterestIndex'])->name('capstone.role-interest.index');
    Route::post('/capstone/minat-peran', [App\Http\Controllers\CapstoneProjectController::class, 'storeRoleInterest'])->name('capstone.role-interest.store');
    Route::get('/capstone/minat-peran/export', [App\Http\Controllers\CapstoneProjectController::class, 'exportRoleInterests'])->name('capstone.role-interest.export');
    Route::delete('/capstone/minat-peran/{interest}', [App\Http\Controllers\CapstoneProjectController::class, 'destroyRoleInterest'])->name('capstone.role-interest.destroy');
    Route::post('/capstone/minat-peran/ajukan-buka', [App\Http\Controllers\CapstoneProjectController::class, 'requestRoleInterestReopen'])->name('capstone.role-interest.request-reopen');
    Route::post('/capstone/minat-peran/{interest}/unlock', [App\Http\Controllers\CapstoneProjectController::class, 'unlockRoleInterest'])->name('capstone.role-interest.unlock');
    Route::post('/capstone/minat-peran/{interest}/lock', [App\Http\Controllers\CapstoneProjectController::class, 'lockRoleInterest'])->name('capstone.role-interest.lock');
    Route::post('/capstone/minat-peran/{interest}/reject-reopen', [App\Http\Controllers\CapstoneProjectController::class, 'rejectRoleInterestReopen'])->name('capstone.role-interest.reject-reopen');
    Route::get('/capstone/kelompok', [App\Http\Controllers\CapstoneProjectController::class, 'groupsIndex'])->name('capstone.groups.index');
    Route::post('/capstone/kelompok/project', [App\Http\Controllers\CapstoneProjectController::class, 'saveGroupProject'])->name('capstone.groups.project.save');
    Route::get('/capstone/milestone', [App\Http\Controllers\CapstoneProjectController::class, 'milestonesIndex'])->name('capstone.milestones.index');
    Route::post('/capstone/milestone/{project}/template', [App\Http\Controllers\CapstoneProjectController::class, 'seedMilestoneTemplate'])->name('capstone.milestones.template');
    Route::post('/capstone/milestone/{project}', [App\Http\Controllers\CapstoneProjectController::class, 'storeMilestone'])->name('capstone.milestones.store');
    Route::put('/capstone/milestone/{milestone}', [App\Http\Controllers\CapstoneProjectController::class, 'updateMilestone'])->name('capstone.milestones.update');
    Route::patch('/capstone/milestone/{milestone}/progress', [App\Http\Controllers\CapstoneProjectController::class, 'updateMilestoneProgress'])->name('capstone.milestones.progress');
    Route::delete('/capstone/milestone/{milestone}', [App\Http\Controllers\CapstoneProjectController::class, 'destroyMilestone'])->name('capstone.milestones.destroy');
    Route::get('/capstone/laporan', [App\Http\Controllers\CapstoneReportController::class, 'index'])->name('capstone.report.index');
    Route::put('/capstone/laporan/{project}/{sectionKey}', [App\Http\Controllers\CapstoneReportController::class, 'saveSection'])->name('capstone.report.save');
    Route::post('/capstone/laporan/{project}/{sectionKey}/review', [App\Http\Controllers\CapstoneReportController::class, 'reviewSection'])->name('capstone.report.review');
    Route::post('/capstone/laporan/{project}/upload-image', [App\Http\Controllers\CapstoneReportController::class, 'uploadImage'])->name('capstone.report.upload-image');
    Route::get('/capstone/laporan/{project}/image/{filename}', [App\Http\Controllers\CapstoneReportController::class, 'serveImage'])->name('capstone.report.image');
    Route::get('/capstone/laporan/{project}/preview', [App\Http\Controllers\CapstoneReportController::class, 'preview'])->name('capstone.report.preview');
    Route::get('/capstone/laporan/{project}/export-pdf', [App\Http\Controllers\CapstoneReportController::class, 'exportPdf'])->name('capstone.report.export-pdf');
    Route::get('/capstone/laporan/{project}/export-word', [App\Http\Controllers\CapstoneReportController::class, 'exportWord'])->name('capstone.report.export-word');
    Route::get('/capstone/luaran', [App\Http\Controllers\CapstoneProjectController::class, 'deliverablesIndex'])->name('capstone.deliverables.index');
    Route::redirect('/capstone/luaran-penilaian', '/capstone/luaran');
    Route::get('/capstone/penilaian', [App\Http\Controllers\CapstoneProjectController::class, 'evaluationsIndex'])->name('capstone.evaluations.index');
    Route::get('/capstone/penilaian/export-excel', [App\Http\Controllers\CapstoneProjectController::class, 'exportEvaluationsExcel'])->name('capstone.evaluations.export-excel');
    Route::get('/capstone/penilaian/export-pdf', [App\Http\Controllers\CapstoneProjectController::class, 'exportEvaluationsPdf'])->name('capstone.evaluations.export-pdf');
    Route::get('/capstone/presentasi', [App\Http\Controllers\CapstonePresentationController::class, 'index'])->name('capstone.presentations.index');
    Route::post('/capstone/presentasi', [App\Http\Controllers\CapstonePresentationController::class, 'store'])->name('capstone.presentations.store');
    Route::delete('/capstone/presentasi/{presentation}', [App\Http\Controllers\CapstonePresentationController::class, 'destroy'])->name('capstone.presentations.destroy');
    Route::get('/capstone/presentasi/{presentation}/berita-acara', [App\Http\Controllers\CapstonePresentationController::class, 'beritaAcaraPdf'])->name('capstone.presentations.berita-acara');
    Route::get('/capstone/kehadiran', [App\Http\Controllers\CapstoneProjectController::class, 'attendanceIndex'])->name('capstone.attendance.index');
    Route::post('/capstone/kehadiran/sesi', [App\Http\Controllers\CapstoneProjectController::class, 'storeAttendanceSession'])->name('capstone.attendance.sessions.store');
    Route::post('/capstone/kehadiran/sesi/{session}/toggle', [App\Http\Controllers\CapstoneProjectController::class, 'toggleAttendanceSession'])->name('capstone.attendance.sessions.toggle');
    Route::delete('/capstone/kehadiran/sesi/{session}', [App\Http\Controllers\CapstoneProjectController::class, 'destroyAttendanceSession'])->name('capstone.attendance.sessions.destroy');
    Route::post('/capstone/kehadiran/sesi/{session}/check-in', [App\Http\Controllers\CapstoneProjectController::class, 'studentCheckInAttendance'])->name('capstone.attendance.check-in');
    Route::post('/capstone/kehadiran/sesi/{session}/approve-all', [App\Http\Controllers\CapstoneProjectController::class, 'approveAllSessionAttendance'])->name('capstone.attendance.sessions.approve-all');
    Route::post('/capstone/kehadiran/record', [App\Http\Controllers\CapstoneProjectController::class, 'upsertAttendanceRecord'])->name('capstone.attendance.record');
    Route::get('/capstone/kehadiran/export', [App\Http\Controllers\CapstoneProjectController::class, 'exportAttendance'])->name('capstone.attendance.export');
    Route::get('/capstone/plot-dosen', [App\Http\Controllers\CapstoneProjectController::class, 'lecturersIndex'])->name('capstone.lecturers.index');
    Route::post('/capstone/plot-dosen', [App\Http\Controllers\CapstoneProjectController::class, 'storeLecturer'])->name('capstone.lecturers.store');
    Route::patch('/capstone/plot-dosen/{lecturer}', [App\Http\Controllers\CapstoneProjectController::class, 'updateLecturer'])->name('capstone.lecturers.update');
    Route::delete('/capstone/plot-dosen/{lecturer}', [App\Http\Controllers\CapstoneProjectController::class, 'destroyLecturer'])->name('capstone.lecturers.destroy');
    Route::get('/capstone/plot-mahasiswa', [App\Http\Controllers\CapstoneProjectController::class, 'studentPlotsIndex'])->name('capstone.student-plots.index');
    Route::post('/capstone/plot-mahasiswa', [App\Http\Controllers\CapstoneProjectController::class, 'storeStudentPlot'])->name('capstone.student-plots.store');
    Route::post('/capstone/plot-mahasiswa/auto-plot', [App\Http\Controllers\CapstoneProjectController::class, 'autoPlotStudents'])->name('capstone.student-plots.auto-plot');
    Route::delete('/capstone/plot-mahasiswa/reset', [App\Http\Controllers\CapstoneProjectController::class, 'resetStudentPlots'])->name('capstone.student-plots.reset');
    Route::get('/capstone/plot-mahasiswa/export', [App\Http\Controllers\CapstoneProjectController::class, 'exportStudentPlots'])->name('capstone.student-plots.export');
    Route::delete('/capstone/plot-mahasiswa/{plot}', [App\Http\Controllers\CapstoneProjectController::class, 'destroyStudentPlot'])->name('capstone.student-plots.destroy');
    Route::get('/capstone/ajukan', [App\Http\Controllers\CapstoneProjectController::class, 'create'])->name('capstone.create');
    Route::post('/capstone/projects', [App\Http\Controllers\CapstoneProjectController::class, 'store'])->name('capstone.projects.store');
    Route::get('/capstone/bimbingan', [App\Http\Controllers\CapstoneProjectController::class, 'mentoringIndex'])->name('capstone.mentoring.index');
    Route::post('/capstone/bimbingan/{log}/review', [App\Http\Controllers\CapstoneProjectController::class, 'reviewLog'])->name('capstone.mentoring.review');
    Route::get('/capstone/projects/{project}', [App\Http\Controllers\CapstoneProjectController::class, 'show'])->name('capstone.projects.show');
    Route::put('/capstone/projects/{project}', [App\Http\Controllers\CapstoneProjectController::class, 'update'])->name('capstone.projects.update');
    Route::delete('/capstone/projects/{project}', [App\Http\Controllers\CapstoneProjectController::class, 'destroy'])->name('capstone.projects.destroy');
    Route::post('/capstone/projects/{project}/review', [App\Http\Controllers\CapstoneProjectController::class, 'review'])->name('capstone.projects.review');
    Route::post('/capstone/projects/{project}/members', [App\Http\Controllers\CapstoneProjectController::class, 'storeMember'])->name('capstone.members.store');
    Route::delete('/capstone/projects/{project}/members/{member}', [App\Http\Controllers\CapstoneProjectController::class, 'destroyMember'])->name('capstone.members.destroy');
    Route::post('/capstone/projects/{project}/logs', [App\Http\Controllers\CapstoneProjectController::class, 'storeLog'])->name('capstone.logs.store');
    Route::put('/capstone/projects/{project}/deliverables', [App\Http\Controllers\CapstoneProjectController::class, 'updateDeliverables'])->name('capstone.projects.deliverables');
    Route::post('/capstone/projects/{project}/evaluate', [App\Http\Controllers\CapstoneProjectController::class, 'evaluate'])->name('capstone.projects.evaluate');
    Route::post('/capstone/projects/{project}/rubric-evaluate', [App\Http\Controllers\CapstoneProjectController::class, 'saveRubricEvaluation'])->name('capstone.projects.rubric-evaluate');
    Route::post('/capstone/projects/{project}/peer-review', [App\Http\Controllers\CapstoneProjectController::class, 'storePeerReview'])->name('capstone.projects.peer-review');

    Route::get('/users/{user}/avatar', [App\Http\Controllers\UserController::class, 'avatar'])
        ->name('users.avatar');

    Route::get('/dashboard/online-users', [\App\Http\Controllers\DashboardController::class, 'onlineUsers'])
        ->name('dashboard.online-users');
    Route::get('/quick-search', \App\Http\Controllers\QuickSearchController::class)
        ->middleware('throttle:60,1')
        ->name('quick-search');
    Route::post('/impersonate/leave', [\App\Http\Controllers\ImpersonationController::class, 'leave'])
        ->name('impersonate.leave');
    // Secure File Download Route
    Route::get('/download-private-file', [\App\Http\Controllers\DownloadController::class, 'downloadPrivateFile'])
        ->name('download.private');

    // Profile Routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/signature', [ProfileController::class, 'updateSignature'])->name('profile.signature.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Chat Routes
    Route::get('/chat', [App\Http\Controllers\ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/{user}', [App\Http\Controllers\ChatController::class, 'show'])->name('chat.show');
    Route::get('/chat/{user}/status', [App\Http\Controllers\ChatController::class, 'status'])->name('chat.status');
    Route::post('/chat/{user}', [App\Http\Controllers\ChatController::class, 'store'])->name('chat.store');

    // Birthday Wishes Routes
    Route::post('/birthday-wishes', [App\Http\Controllers\BirthdayWishController::class, 'store'])->name('birthday-wishes.store');
    Route::get('/birthday-wishes/{user}', [App\Http\Controllers\BirthdayWishController::class, 'index'])->name('birthday-wishes.index');

    Route::get('/theses/export-excel', [App\Http\Controllers\ThesisController::class, 'exportExcel'])->name('theses.export-excel');
    Route::get('/theses/export-pdf', [App\Http\Controllers\ThesisController::class, 'exportPdf'])->name('theses.export-pdf');
    Route::post('/theses/{thesis}/toggle-acc/{type}', [App\Http\Controllers\ThesisController::class, 'toggleAcc'])->name('theses.toggle-acc');
    
    // Data Migrasi Skripsi (Bypass), Audit Clean, & Mahasiswa Belum Mengajukan
    Route::middleware(['role:admin,kaprodi'])->group(function () {
        Route::get('/theses/unsubmitted-students', [App\Http\Controllers\ThesisController::class, 'unsubmittedStudents'])->name('theses.unsubmitted-students');
        Route::get('/theses/unsubmitted-students/export-excel', [App\Http\Controllers\ThesisController::class, 'exportUnsubmittedExcel'])->name('theses.unsubmitted-students.export-excel');
        Route::get('/theses/unsubmitted-students/export-pdf', [App\Http\Controllers\ThesisController::class, 'exportUnsubmittedPdf'])->name('theses.unsubmitted-students.export-pdf');
        Route::get('/theses/clean-audit', [App\Http\Controllers\ThesisController::class, 'cleanAudit'])->name('theses.clean-audit');
        Route::get('/theses/migration/template', [App\Http\Controllers\ThesisController::class, 'downloadTemplate'])->name('theses.migration.template');
        Route::post('/theses/migration/import', [App\Http\Controllers\ThesisController::class, 'importExcel'])->name('theses.migration.import');
        Route::get('/theses/migration', [App\Http\Controllers\ThesisController::class, 'createMigration'])->name('theses.migration.create');
        Route::post('/theses/migration', [App\Http\Controllers\ThesisController::class, 'storeMigration'])->name('theses.migration.store');
    });
    Route::get('/theses/kanban', [App\Http\Controllers\ThesisController::class, 'kanban'])->name('theses.kanban');
    Route::post('/theses/check-title', [App\Http\Controllers\ThesisController::class, 'checkTitle'])->name('theses.check-title');
    Route::resource('theses', App\Http\Controllers\ThesisController::class);
    Route::post('/theses/{thesis}/assign', [App\Http\Controllers\ThesisController::class, 'assignPembimbing'])->name('theses.assign');
    Route::post('/theses/{thesis}/unassign', [App\Http\Controllers\ThesisController::class, 'unassignPembimbing'])->name('theses.unassign');
    // Seminar Applications
    Route::get('/seminar-applications', [App\Http\Controllers\SeminarApplicationController::class, 'index'])->name('seminar-applications.index');
    Route::get('/seminar-applications/export-excel', [App\Http\Controllers\SeminarApplicationController::class, 'exportExcel'])->name('seminar-applications.export-excel');
    Route::get('/seminar-applications/export-payment-pdf', [App\Http\Controllers\SeminarApplicationController::class, 'exportPaymentPdf'])->name('seminar-applications.export-payment-pdf');
    Route::get('/seminar-applications/export-payment-word', [App\Http\Controllers\SeminarApplicationController::class, 'exportPaymentWord'])->name('seminar-applications.export-payment-word');
    Route::post('/seminar-applications', [App\Http\Controllers\SeminarApplicationController::class, 'store'])->name('seminar-applications.store');
    Route::post('/seminar-applications/upload-template', [App\Http\Controllers\SeminarApplicationController::class, 'uploadTemplate'])->name('seminar-applications.upload-template');
    Route::patch('/seminar-applications/{application}/validate', [App\Http\Controllers\SeminarApplicationController::class, 'validateApplication'])->name('seminar-applications.validate');
    Route::get('/seminar-applications/{application}/form-pdf', [App\Http\Controllers\SeminarApplicationController::class, 'downloadFormPdf'])->name('seminar-applications.form-pdf');
    Route::get('/seminar-applications/{application}/download-zip', [App\Http\Controllers\SeminarApplicationController::class, 'downloadZip'])->name('seminar-applications.download-zip');
    Route::delete('/seminar-applications/{application}', [App\Http\Controllers\SeminarApplicationController::class, 'destroy'])->name('seminar-applications.destroy');
    Route::post('/seminar-applications/admin-register', [App\Http\Controllers\SeminarApplicationController::class, 'adminRegister'])->name('seminar-applications.admin-register')->middleware('role:admin,kaprodi');

    // Digital Repository & External Academic Journals & Books
    Route::get('/repositories/journals', [\App\Http\Controllers\ThesisRepositoryController::class, 'journals'])->name('repositories.journals');
    Route::get('/repositories/books', [\App\Http\Controllers\ThesisRepositoryController::class, 'books'])->name('repositories.books');
    Route::get('/repositories/bookmarks', [\App\Http\Controllers\ThesisRepositoryController::class, 'bookmarks'])->name('repositories.bookmarks');
    Route::post('/repositories/bookmarks/toggle', [\App\Http\Controllers\ThesisRepositoryController::class, 'toggleBookmark'])->name('repositories.bookmarks.toggle');
    Route::delete('/repositories/bookmarks/{bookmark}', [\App\Http\Controllers\ThesisRepositoryController::class, 'destroyBookmark'])->name('repositories.bookmarks.destroy');
    Route::patch('/repositories/bookmarks/{bookmark}/notes', [\App\Http\Controllers\ThesisRepositoryController::class, 'updateBookmarkNotes'])->name('repositories.bookmarks.notes');
    Route::post('/repositories/bookmarks/folders', [\App\Http\Controllers\ThesisRepositoryController::class, 'storeFolder'])->name('repositories.bookmarks.folders.store');
    Route::patch('/repositories/bookmarks/folders/{folder}', [\App\Http\Controllers\ThesisRepositoryController::class, 'updateFolder'])->name('repositories.bookmarks.folders.update');
    Route::delete('/repositories/bookmarks/folders/{folder}', [\App\Http\Controllers\ThesisRepositoryController::class, 'destroyFolder'])->name('repositories.bookmarks.folders.destroy');
    Route::post('/repositories/bookmarks/folders/templates', [\App\Http\Controllers\ThesisRepositoryController::class, 'createTemplateFolders'])->name('repositories.bookmarks.folders.template');
    Route::patch('/repositories/bookmarks/{bookmark}/folder', [\App\Http\Controllers\ThesisRepositoryController::class, 'assignBookmarkFolder'])->name('repositories.bookmarks.assign_folder');
    Route::get('/repositories/bookmarks/export-citations', [\App\Http\Controllers\ThesisRepositoryController::class, 'exportCitations'])->name('repositories.bookmarks.export_citations');
    Route::get('/repositories/sync-page/{page}', [\App\Http\Controllers\ThesisRepositoryController::class, 'syncPage'])->name('repositories.sync-page');
    Route::get('/repositories/export-excel', [\App\Http\Controllers\ThesisRepositoryController::class, 'exportExcel'])->name('repositories.export-excel');
    Route::get('/repositories/export-pdf', [\App\Http\Controllers\ThesisRepositoryController::class, 'exportPdf'])->name('repositories.export-pdf');
    Route::get('/repositories/{repository}/bab1', [\App\Http\Controllers\ThesisRepositoryController::class, 'streamBab1'])->name('repositories.bab1');
    Route::get('/repositories/{repository}/bab2', [\App\Http\Controllers\ThesisRepositoryController::class, 'streamBab2'])->name('repositories.bab2');
    Route::get('/repositories/{repository}/bab3', [\App\Http\Controllers\ThesisRepositoryController::class, 'streamBab3'])->name('repositories.bab3');
    Route::get('/repositories/{repository}/bab4', [\App\Http\Controllers\ThesisRepositoryController::class, 'streamBab4'])->name('repositories.bab4');
    Route::get('/repositories/{repository}/bab5', [\App\Http\Controllers\ThesisRepositoryController::class, 'streamBab5'])->name('repositories.bab5');
    Route::get('/repositories/{repository}/bab6', [\App\Http\Controllers\ThesisRepositoryController::class, 'streamBab6'])->name('repositories.bab6');
    Route::get('/repositories', [\App\Http\Controllers\ThesisRepositoryController::class, 'index'])->name('repositories.index');
    Route::middleware(['role:admin,kaprodi'])->group(function () {
        Route::get('/repositories/monitoring', [\App\Http\Controllers\ThesisRepositoryController::class, 'monitoring'])->name('repositories.monitoring');
        Route::get('/repositories/monitoring/{user}/collection', [\App\Http\Controllers\ThesisRepositoryController::class, 'userCollection'])->name('repositories.monitoring.user-collection');
        Route::post('/repositories/journals/sync-fasilkom', [\App\Http\Controllers\ThesisRepositoryController::class, 'syncFasilkomJournals'])->name('repositories.journals.sync-fasilkom');
        Route::get('/repositories/unsub-info', [\App\Http\Controllers\ThesisRepositoryController::class, 'unsubInfo'])->name('repositories.unsub-info');
        Route::post('/repositories/sync-unsub-chunk', [\App\Http\Controllers\ThesisRepositoryController::class, 'syncUnsubChunk'])->name('repositories.sync-unsub-chunk');
        Route::post('/repositories/sync-completed', [\App\Http\Controllers\ThesisRepositoryController::class, 'syncCompletedTheses'])->name('repositories.sync-completed');
        Route::get('/repositories/import', [App\Http\Controllers\ThesisRepositoryController::class, 'createImport'])->name('repositories.import.create');
        Route::post('/repositories/import', [App\Http\Controllers\ThesisRepositoryController::class, 'storeImport'])->name('repositories.import.store');
        Route::get('/repositories/template', [App\Http\Controllers\ThesisRepositoryController::class, 'downloadTemplate'])->name('repositories.template');
        Route::post('/repositories/clean-advisors', [\App\Http\Controllers\ThesisRepositoryController::class, 'cleanAdvisorsData'])->name('repositories.clean-advisors');
        Route::post('/repositories/fix-years', [\App\Http\Controllers\ThesisRepositoryController::class, 'fixYears'])->name('repositories.fix-years');
        Route::put('/repositories/{repository}', [\App\Http\Controllers\ThesisRepositoryController::class, 'update'])->name('repositories.update');
        Route::delete('/repositories/{repository}', [\App\Http\Controllers\ThesisRepositoryController::class, 'destroy'])->name('repositories.destroy');
    });

    // Seminar Examiner Routes
    Route::get('/seminar-examiner', [App\Http\Controllers\SeminarExaminerController::class, 'index'])->name('seminar-examiner.index');
    Route::get('/seminar-examiner/{detail}', [App\Http\Controllers\SeminarExaminerController::class, 'show'])->name('seminar-examiner.show');
    Route::get('/seminar-examiner/{detail}/grading', [App\Http\Controllers\SeminarExaminerController::class, 'grading'])->name('seminar-examiner.grading');
    Route::post('/seminar-examiner/{detail}/grading', [App\Http\Controllers\SeminarExaminerController::class, 'storeGrading'])->name('seminar-examiner.store-grading');
    Route::post('/seminar-examiner/{detail}/revision', [App\Http\Controllers\SeminarExaminerController::class, 'storeRevision'])->name('seminar-examiner.store-revision');
    Route::put('/seminar-examiner/messages/{message}', [App\Http\Controllers\SeminarExaminerController::class, 'updateRevisionMessage'])->name('seminar-examiner.update-message');
    Route::post('/seminar-examiner/revisions/{revision}/approve', [App\Http\Controllers\SeminarExaminerController::class, 'approveRevision'])->name('seminar-examiner.approve-revision');
    Route::post('/seminar-examiner/revisions/{revision}/unapprove', [App\Http\Controllers\SeminarExaminerController::class, 'unapproveRevision'])->name('seminar-examiner.unapprove-revision');
    Route::post('/seminar-examiner/{detail}/approve-direct', [App\Http\Controllers\SeminarExaminerController::class, 'approveRevisionDirect'])->name('seminar-examiner.approve-revision-direct');
    Route::get('/seminar-examiner/{detail}/export-berita-acara', [App\Http\Controllers\SeminarExaminerController::class, 'exportBeritaAcara'])->name('seminar-examiner.export-berita-acara');
    Route::get('/seminar-examiner/revisions/{revision}/print', [App\Http\Controllers\SeminarExaminerController::class, 'printRevision'])->name('seminar-examiner.print-revision');

    // Thesis Defense Examiner Routes
    Route::get('/defense-examiner', [App\Http\Controllers\ThesisDefenseExaminerController::class, 'index'])->name('defense-examiner.index');
    Route::get('/defense-examiner/{detail}', [App\Http\Controllers\ThesisDefenseExaminerController::class, 'show'])->name('defense-examiner.show');
    Route::get('/defense-examiner/{detail}/grading', [App\Http\Controllers\ThesisDefenseExaminerController::class, 'grading'])->name('defense-examiner.grading');
    Route::post('/defense-examiner/{detail}/grading', [App\Http\Controllers\ThesisDefenseExaminerController::class, 'storeGrading'])->name('defense-examiner.store-grading');
    Route::post('/defense-examiner/{detail}/revision', [App\Http\Controllers\ThesisDefenseExaminerController::class, 'storeRevision'])->name('defense-examiner.store-revision');
    Route::put('/defense-examiner/messages/{message}', [App\Http\Controllers\ThesisDefenseExaminerController::class, 'updateRevisionMessage'])->name('defense-examiner.update-message');
    Route::post('/defense-examiner/revisions/{revision}/approve', [App\Http\Controllers\ThesisDefenseExaminerController::class, 'approveRevision'])->name('defense-examiner.approve-revision');
    Route::post('/defense-examiner/revisions/{revision}/unapprove', [App\Http\Controllers\ThesisDefenseExaminerController::class, 'unapproveRevision'])->name('defense-examiner.unapprove-revision');
    Route::post('/defense-examiner/{detail}/approve-direct', [App\Http\Controllers\ThesisDefenseExaminerController::class, 'approveRevisionDirect'])->name('defense-examiner.approve-revision-direct');
    Route::get('/defense-examiner/{detail}/export-berita-acara', [App\Http\Controllers\ThesisDefenseExaminerController::class, 'exportBeritaAcara'])->name('defense-examiner.export-berita-acara');
    Route::get('/defense-examiner/revisions/{revision}/print', [App\Http\Controllers\ThesisDefenseExaminerController::class, 'printRevision'])->name('defense-examiner.print-revision');

    // Student Seminar Revision Routes
    Route::get('/student-seminar-revisions', [App\Http\Controllers\StudentSeminarRevisionController::class, 'index'])->name('student-seminar-revisions.index');
    Route::get('/student-seminar-revisions/{revision}', [App\Http\Controllers\StudentSeminarRevisionController::class, 'show'])->name('student-seminar-revisions.show');
    Route::post('/student-seminar-revisions/{revision}/reply', [App\Http\Controllers\StudentSeminarRevisionController::class, 'storeReply'])->name('student-seminar-revisions.store-reply');
    Route::get('/student-seminar-revisions/{revision}/print', [App\Http\Controllers\StudentSeminarRevisionController::class, 'printPdf'])->name('student-seminar-revisions.print-pdf');

    // Student Thesis Defense Revision Routes
    Route::get('/student-defense-revisions', [App\Http\Controllers\StudentThesisDefenseRevisionController::class, 'index'])->name('student-defense-revisions.index');
    Route::get('/student-defense-revisions/{revision}', [App\Http\Controllers\StudentThesisDefenseRevisionController::class, 'show'])->name('student-defense-revisions.show');
    Route::post('/student-defense-revisions/{revision}/reply', [App\Http\Controllers\StudentThesisDefenseRevisionController::class, 'storeReply'])->name('student-defense-revisions.store-reply');
    Route::get('/student-defense-revisions/{revision}/print', [App\Http\Controllers\StudentThesisDefenseRevisionController::class, 'printPdf'])->name('student-defense-revisions.print-pdf');
    Route::get('/student/history', [App\Http\Controllers\StudentHistoryController::class, 'index'])->name('student.history');

    // Yudisium, Bebas Tanggungan & SKL Digital (Mahasiswa & Download SKL)
    Route::get('/student/graduation', [App\Http\Controllers\GraduationController::class, 'studentIndex'])->name('student.graduation');
    Route::post('/student/graduation', [App\Http\Controllers\GraduationController::class, 'studentStore'])->name('student.graduation.store');
    Route::get('/graduations/{graduation}/skl-pdf', [App\Http\Controllers\GraduationController::class, 'downloadSkl'])->name('graduations.download-skl');

    // Thesis Defense Applications (Sidang)
    Route::get('/thesis-defense-applications', [App\Http\Controllers\ThesisDefenseApplicationController::class, 'index'])->name('thesis-defense-applications.index');
    Route::get('/thesis-defense-applications/export-excel', [App\Http\Controllers\ThesisDefenseApplicationController::class, 'exportExcel'])->name('thesis-defense-applications.export-excel');
    Route::get('/thesis-defense-applications/export-payment-pdf', [App\Http\Controllers\ThesisDefenseApplicationController::class, 'exportPaymentPdf'])->name('thesis-defense-applications.export-payment-pdf');
    Route::get('/thesis-defense-applications/export-payment-word', [App\Http\Controllers\ThesisDefenseApplicationController::class, 'exportPaymentWord'])->name('thesis-defense-applications.export-payment-word');
    Route::post('/thesis-defense-applications', [App\Http\Controllers\ThesisDefenseApplicationController::class, 'store'])->name('thesis-defense-applications.store');
    Route::post('/thesis-defense-applications/upload-template', [App\Http\Controllers\ThesisDefenseApplicationController::class, 'uploadTemplate'])->name('thesis-defense-applications.upload-template');
    Route::patch('/thesis-defense-applications/{application}/validate', [App\Http\Controllers\ThesisDefenseApplicationController::class, 'validateApplication'])->name('thesis-defense-applications.validate');
    Route::get('/thesis-defense-applications/{application}/form-pdf', [App\Http\Controllers\ThesisDefenseApplicationController::class, 'downloadFormPdf'])->name('thesis-defense-applications.form-pdf');
    Route::get('/thesis-defense-applications/{application}/download-zip', [App\Http\Controllers\ThesisDefenseApplicationController::class, 'downloadZip'])->name('thesis-defense-applications.download-zip');
    Route::delete('/thesis-defense-applications/{application}', [App\Http\Controllers\ThesisDefenseApplicationController::class, 'destroy'])->name('thesis-defense-applications.destroy');
    Route::post('/thesis-defense-applications/admin-register', [App\Http\Controllers\ThesisDefenseApplicationController::class, 'adminRegister'])->name('thesis-defense-applications.admin-register')->middleware('role:admin,kaprodi');

    Route::resource('mentoring-sessions', App\Http\Controllers\MentoringSessionController::class);
    Route::get('/mentoring-sessions-student', [App\Http\Controllers\MentoringSessionController::class, 'index'])->name('mentoring.student_index');
    Route::post('/mentoring-sessions/{session}/add-students', [App\Http\Controllers\MentoringSessionController::class, 'addStudents'])->name('mentoring-sessions.add-students');
    Route::get('/mentoring-sessions-live-attendance', [App\Http\Controllers\MentoringSessionController::class, 'liveAttendance'])->name('mentoring-sessions.live-attendance');
    Route::get('/mentoring-sessions-slot-availability', [App\Http\Controllers\MentoringSessionController::class, 'slotAvailability'])->name('mentoring-sessions.slot-availability');
    Route::patch('/mentoring-sessions/{session}/status', [App\Http\Controllers\MentoringSessionController::class, 'updateStatus'])->name('mentoring-sessions.status');
    Route::post('/mentoring-sessions/bulk-status', [App\Http\Controllers\MentoringSessionController::class, 'bulkStatus'])->name('mentoring-sessions.bulk-status');
    Route::post('/mentoring-sessions/{session}/upload-document', [App\Http\Controllers\MentoringSessionController::class, 'uploadDocument'])->name('mentoring-sessions.upload-document');
    Route::delete('/mentoring-sessions/{session}/document', [App\Http\Controllers\MentoringSessionController::class, 'deleteDocument'])->name('mentoring-sessions.delete-document');
    Route::match(['get', 'post'], '/mentoring-sessions/{session}/confirm-attendance', [App\Http\Controllers\MentoringSessionController::class, 'confirmAttendance'])->name('mentoring-sessions.confirm-attendance');

    // Logbooks
    Route::get('/logbooks', [App\Http\Controllers\LogbookController::class, 'index'])->name('logbooks.index');
    Route::get('/logbooks/export-pdf', [App\Http\Controllers\LogbookController::class, 'exportPdf'])->name('logbooks.export-pdf');
    Route::get('/theses/{thesis}/logbooks', [App\Http\Controllers\LogbookController::class, 'show'])->name('theses.logbooks');
    Route::get('/theses/{thesis}/logbooks/quick-preview', [App\Http\Controllers\LogbookController::class, 'quickPreview'])->name('theses.logbooks.quick-preview');
    Route::get('/theses/{thesis}/logbooks/export-pdf', [App\Http\Controllers\LogbookController::class, 'exportPdf'])->name('theses.logbooks.export-pdf');

    // Seminar & Defense Schedule Simulation & Import (Admin & Kaprodi)
    Route::middleware(['role:admin,kaprodi'])->group(function () {
        Route::get('/seminar-schedules/template', [App\Http\Controllers\SeminarScheduleController::class, 'downloadTemplate'])->name('seminar-schedules.template');
        Route::post('/seminar-schedules/import', [App\Http\Controllers\SeminarScheduleController::class, 'import'])->name('seminar-schedules.import');
        Route::get('/seminar-schedules/export-batch-word', [App\Http\Controllers\SeminarScheduleController::class, 'exportBatchWord'])->name('seminar-schedules.export-batch-word');
        Route::get('/seminar-schedules/{seminar_schedule}/export-word', [App\Http\Controllers\SeminarScheduleController::class, 'exportWord'])->name('seminar-schedules.export-word');

        Route::get('/thesis-defense-schedules/template', [App\Http\Controllers\ThesisDefenseScheduleController::class, 'downloadTemplate'])->name('thesis-defense-schedules.template');
        Route::post('/thesis-defense-schedules/import', [App\Http\Controllers\ThesisDefenseScheduleController::class, 'import'])->name('thesis-defense-schedules.import');
        Route::get('/thesis-defense-schedules/export-batch-word', [App\Http\Controllers\ThesisDefenseScheduleController::class, 'exportBatchWord'])->name('thesis-defense-schedules.export-batch-word');
        Route::get('/thesis-defense-schedules/{thesis_defense_schedule}/export-word', [App\Http\Controllers\ThesisDefenseScheduleController::class, 'exportWord'])->name('thesis-defense-schedules.export-word');

        Route::get('/seminar-schedules/simulation', [App\Http\Controllers\ScheduleSimulationController::class, 'seminarIndex'])->name('seminar-schedules.simulation');
        Route::post('/seminar-schedules/simulation/run', [App\Http\Controllers\ScheduleSimulationController::class, 'seminarRun'])->name('seminar-schedules.simulation.run');
        Route::post('/seminar-schedules/simulation/apply', [App\Http\Controllers\ScheduleSimulationController::class, 'seminarApply'])->name('seminar-schedules.simulation.apply');

        Route::get('/thesis-defense-schedules/simulation', [App\Http\Controllers\ScheduleSimulationController::class, 'defenseIndex'])->name('thesis-defense-schedules.simulation');
        Route::post('/thesis-defense-schedules/simulation/run', [App\Http\Controllers\ScheduleSimulationController::class, 'defenseRun'])->name('thesis-defense-schedules.simulation.run');
        Route::post('/thesis-defense-schedules/simulation/apply', [App\Http\Controllers\ScheduleSimulationController::class, 'defenseApply'])->name('thesis-defense-schedules.simulation.apply');
    });

    // Seminar & Defense Schedules (Accessible by Admin, Kaprodi, and Dosen)
    Route::get('/seminar-schedules/export-batch-pdf', [App\Http\Controllers\SeminarScheduleController::class, 'exportBatchPdf'])->name('seminar-schedules.export-batch-pdf');
    Route::get('/seminar-schedules/{seminar_schedule}/export-pdf', [App\Http\Controllers\SeminarScheduleController::class, 'exportPdf'])->name('seminar-schedules.export-pdf');
    Route::resource('seminar-schedules', App\Http\Controllers\SeminarScheduleController::class);

    Route::get('/thesis-defense-schedules/export-batch-pdf', [App\Http\Controllers\ThesisDefenseScheduleController::class, 'exportBatchPdf'])->name('thesis-defense-schedules.export-batch-pdf');
    Route::get('/thesis-defense-schedules/{thesis_defense_schedule}/export-pdf', [App\Http\Controllers\ThesisDefenseScheduleController::class, 'exportPdf'])->name('thesis-defense-schedules.export-pdf');
    Route::resource('thesis-defense-schedules', App\Http\Controllers\ThesisDefenseScheduleController::class);

    // Guidance Documents (Accessible to all authenticated users)
    Route::get('/guidance-documents', [App\Http\Controllers\GuidanceDocumentController::class, 'index'])->name('guidance-documents.index');
    Route::get('/guidance-documents/{guidanceDocument}/download', [App\Http\Controllers\GuidanceDocumentController::class, 'download'])->name('guidance-documents.download');
    Route::get('/guidance-documents/{guidanceDocument}/view', [App\Http\Controllers\GuidanceDocumentController::class, 'view'])->name('guidance-documents.view');
    Route::get('/guidance-documents/{guidanceDocument}', [App\Http\Controllers\GuidanceDocumentController::class, 'show'])->name('guidance-documents.show');

    // Admin & Kaprodi Routes
    Route::middleware(['role:admin,kaprodi'])->group(function () {
        // Guidance Documents Management
        Route::post('/guidance-documents/preview-markdown', [App\Http\Controllers\GuidanceDocumentController::class, 'previewMarkdown'])->name('guidance-documents.preview-markdown');
        Route::post('/guidance-documents', [App\Http\Controllers\GuidanceDocumentController::class, 'store'])->name('guidance-documents.store');
        Route::match(['put', 'patch'], '/guidance-documents/{guidanceDocument}', [App\Http\Controllers\GuidanceDocumentController::class, 'update'])->name('guidance-documents.update');
        Route::delete('/guidance-documents/{guidanceDocument}', [App\Http\Controllers\GuidanceDocumentController::class, 'destroy'])->name('guidance-documents.destroy');
        Route::match(['post', 'patch'], '/guidance-documents/{guidanceDocument}/toggle', [App\Http\Controllers\GuidanceDocumentController::class, 'toggleStatus'])->name('guidance-documents.toggle');

        // Announcements
        Route::get('/announcements', [App\Http\Controllers\AnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('/announcements', [App\Http\Controllers\AnnouncementController::class, 'store'])->name('announcements.store');
        Route::patch('/announcements/{announcement}', [App\Http\Controllers\AnnouncementController::class, 'update'])->name('announcements.update');
        Route::delete('/announcements/{announcement}', [App\Http\Controllers\AnnouncementController::class, 'destroy'])->name('announcements.destroy');
        Route::post('/announcements/{announcement}/toggle', [App\Http\Controllers\AnnouncementController::class, 'toggleStatus'])->name('announcements.toggle');

        // FAQ Management
        Route::get('/manage/faqs', [App\Http\Controllers\FaqController::class, 'manage'])->name('faqs.manage');
        Route::post('/manage/faqs', [App\Http\Controllers\FaqController::class, 'store'])->name('faqs.store');
        Route::match(['put', 'patch'], '/manage/faqs/{faq}', [App\Http\Controllers\FaqController::class, 'update'])->name('faqs.update');
        Route::delete('/manage/faqs/{faq}', [App\Http\Controllers\FaqController::class, 'destroy'])->name('faqs.destroy');
        Route::post('/manage/faqs/{faq}/toggle', [App\Http\Controllers\FaqController::class, 'toggle'])->name('faqs.toggle');

        // System Logs & Login Activity Monitoring
        Route::get('/admin/logs/login-activity/export', [App\Http\Controllers\ActivityLogController::class, 'exportLoginActivity'])->name('admin.logs.login-activity.export');
        Route::get('/admin/logs/login-activity/{user}/history', [App\Http\Controllers\ActivityLogController::class, 'userLoginHistory'])->name('admin.logs.login-activity.user-history');
        Route::get('/admin/logs/login-activity', [App\Http\Controllers\ActivityLogController::class, 'loginActivity'])->name('admin.logs.login-activity');
        Route::get('/admin/logs/export', [App\Http\Controllers\ActivityLogController::class, 'export'])->name('admin.logs.export');
        Route::get('/admin/logs', [App\Http\Controllers\ActivityLogController::class, 'index'])->name('admin.logs');

        // Database Backup & Restore (Strict Admin-only)
        Route::middleware('role:admin')->group(function () {
            Route::get('/admin/backups', [App\Http\Controllers\BackupController::class, 'index'])->name('admin.backups.index');
            Route::post('/admin/backups/create', [App\Http\Controllers\BackupController::class, 'createBackup'])->name('admin.backups.create');
            Route::get('/admin/backups/{filename}/download', [App\Http\Controllers\BackupController::class, 'download'])->name('admin.backups.download');
            Route::post('/admin/backups/{filename}/restore', [App\Http\Controllers\BackupController::class, 'restore'])->name('admin.backups.restore');
            Route::post('/admin/backups/upload-restore', [App\Http\Controllers\BackupController::class, 'uploadAndRestore'])->name('admin.backups.upload-restore');
            Route::delete('/admin/backups/{filename}', [App\Http\Controllers\BackupController::class, 'destroy'])->name('admin.backups.destroy');
        });

        // Analytics & Charts
        Route::get('/analytics/export-excel', [App\Http\Controllers\AnalyticsChartController::class, 'exportExcel'])->name('analytics.export-excel');
        Route::get('/analytics/export-pdf', [App\Http\Controllers\AnalyticsChartController::class, 'exportPdf'])->name('analytics.export-pdf');
        Route::get('/analytics', [App\Http\Controllers\AnalyticsChartController::class, 'index'])->name('analytics.index');

        // Monitoring
        Route::get('/monitoring/uncompleted-mentoring/export-excel', [App\Http\Controllers\MonitoringController::class, 'exportUncompletedMentoringExcel'])->name('monitoring.uncompleted-mentoring.export-excel');
        Route::post('/monitoring/uncompleted-mentoring/remind', [App\Http\Controllers\MonitoringController::class, 'sendUncompletedMentoringReminder'])->name('monitoring.uncompleted-mentoring.remind');
        Route::get('/monitoring/uncompleted-mentoring', [App\Http\Controllers\MonitoringController::class, 'uncompletedMentoring'])->name('monitoring.uncompleted-mentoring');
        Route::get('/monitoring/activity/export-excel', [App\Http\Controllers\MonitoringController::class, 'exportActivityExcel'])->name('monitoring.activity.export-excel');
        Route::get('/monitoring/activity/export-pdf', [App\Http\Controllers\MonitoringController::class, 'exportActivityPdf'])->name('monitoring.activity.export-pdf');
        Route::post('/monitoring/activity/remind', [App\Http\Controllers\MonitoringController::class, 'sendActivityReminder'])->name('monitoring.activity.remind');
        Route::get('/monitoring/activity', [App\Http\Controllers\MonitoringController::class, 'activity'])->name('monitoring.activity');
        Route::get('/monitoring/weekly/export-excel', [App\Http\Controllers\MonitoringController::class, 'exportWeeklyExcel'])->name('monitoring.weekly.export-excel');
        Route::post('/monitoring/weekly/{thesis}/remind', [App\Http\Controllers\MonitoringController::class, 'sendWeeklyReminder'])->name('monitoring.weekly.remind');
        Route::get('/monitoring/weekly', [App\Http\Controllers\MonitoringController::class, 'weekly'])->name('monitoring.weekly');
        Route::get('/monitoring/revisions', [App\Http\Controllers\MonitoringController::class, 'revisions'])->name('monitoring.revisions');
        Route::get('/monitoring/defense-revisions', [App\Http\Controllers\MonitoringController::class, 'defenseRevisions'])->name('monitoring.defense-revisions');
        Route::get('/monitoring/seminar-revisions/{detail}/print', [App\Http\Controllers\MonitoringController::class, 'printSeminarRevision'])->name('monitoring.seminar-revisions.print');
        Route::get('/monitoring/defense-revisions/{detail}/print', [App\Http\Controllers\MonitoringController::class, 'printDefenseRevision'])->name('monitoring.defense-revisions.print');
        Route::get('/monitoring/batch-export-revisions', [App\Http\Controllers\MonitoringController::class, 'batchExportRevisions'])->name('monitoring.batch-export-revisions');
        Route::get('/monitoring/defense-scores/export-excel', [App\Http\Controllers\MonitoringController::class, 'exportDefenseScoresExcel'])->name('monitoring.defense-scores.export-excel');
        Route::get('/monitoring/defense-scores/export-pdf', [App\Http\Controllers\MonitoringController::class, 'exportDefenseScoresPdf'])->name('monitoring.defense-scores.export-pdf');
        Route::get('/monitoring/advanced-reporting', [App\Http\Controllers\AdvancedReportingController::class, 'index'])->name('monitoring.advanced-reporting');
        Route::get('/monitoring/defense-scores/{detail}/berita-acara', [App\Http\Controllers\MonitoringController::class, 'exportBeritaAcara'])->name('monitoring.defense-scores.berita-acara');
        Route::get('/monitoring/seminar-scores/{detail}/berita-acara', [App\Http\Controllers\MonitoringController::class, 'exportBeritaAcaraSeminar'])->name('monitoring.seminar-scores.berita-acara');
        Route::get('/monitoring/defense-scores', [App\Http\Controllers\MonitoringController::class, 'defenseScores'])->name('monitoring.defense-scores');
        Route::get('/monitoring/critical', [App\Http\Controllers\MonitoringController::class, 'criticalStudents'])->name('monitoring.critical');
        Route::get('/monitoring/batch-export-berita-acara', [App\Http\Controllers\MonitoringController::class, 'batchExportBeritaAcara'])->name('monitoring.batch-export-berita-acara');
        Route::get('/monitoring/export', [App\Http\Controllers\MonitoringController::class, 'export'])->name('monitoring.export');
        Route::get('/monitoring', [App\Http\Controllers\MonitoringController::class, 'index'])->name('monitoring.index');

        // Document Generation & Settings
        Route::get('/documents/sk-penguji-seminar/{schedule}', [App\Http\Controllers\DocumentController::class, 'generateSKTimPengujiSeminar'])->name('documents.sk-penguji-seminar');
        Route::get('/documents/sk-penguji-sidang/{schedule}', [App\Http\Controllers\DocumentController::class, 'generateSKTimPengujiSidang'])->name('documents.sk-penguji-sidang');
        Route::get('/admin/letter-settings', [App\Http\Controllers\LetterSettingController::class, 'index'])->name('admin.letter-settings.index');
        Route::put('/admin/letter-settings/{letterSetting}', [App\Http\Controllers\LetterSettingController::class, 'update'])->name('admin.letter-settings.update');

        // Yudisium & Bebas Tanggungan Management (Admin & Kaprodi)
        Route::get('/admin/graduations', [App\Http\Controllers\GraduationController::class, 'adminIndex'])->name('graduations.index');
        Route::post('/admin/graduations/{graduation}/verify', [App\Http\Controllers\GraduationController::class, 'adminVerify'])->name('graduations.verify');
        Route::delete('/admin/graduations/{graduation}', [App\Http\Controllers\GraduationController::class, 'adminDestroy'])->name('graduations.destroy');

        // User Management
        Route::get('/users/export', [App\Http\Controllers\UserController::class, 'export'])->name('users.export');
        Route::post('/users/import', [App\Http\Controllers\UserController::class, 'import'])->name('users.import');
        Route::post('/users/bulk-delete', [App\Http\Controllers\UserController::class, 'bulkDelete'])->name('users.bulk-delete');
        Route::post('/users/{user}/toggle', [App\Http\Controllers\UserController::class, 'toggleStatus'])->name('users.toggle');
        Route::post('/users/{user}/reset-password', [App\Http\Controllers\UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::post('/users/{user}/impersonate', [App\Http\Controllers\ImpersonationController::class, 'start'])->name('users.impersonate');
        Route::resource('users', App\Http\Controllers\UserController::class)->except(['show']);

        // Perwalian Akademik Management (Admin & Kaprodi)
        Route::put('/perwalian/schedule', [App\Http\Controllers\PerwalianAdminController::class, 'updateSchedule'])->name('perwalian.schedule.update');
        Route::post('/perwalian/schedule/slots', [App\Http\Controllers\PerwalianAdminController::class, 'storeAdvisorSchedule'])->name('perwalian.schedule.slots.store');
        Route::put('/perwalian/schedule/slots/{schedule}', [App\Http\Controllers\PerwalianAdminController::class, 'updateAdvisorSchedule'])->name('perwalian.schedule.slots.update');
        Route::delete('/perwalian/schedule/slots/{schedule}', [App\Http\Controllers\PerwalianAdminController::class, 'destroyAdvisorSchedule'])->name('perwalian.schedule.slots.destroy');
        Route::get('/perwalian/assignments', [App\Http\Controllers\PerwalianAdminController::class, 'assignments'])->name('perwalian.assignments.index');
        Route::post('/perwalian/assignments', [App\Http\Controllers\PerwalianAdminController::class, 'assign'])->name('perwalian.assignments.store');
        Route::post('/perwalian/assignments/import', [App\Http\Controllers\PerwalianAdminController::class, 'importAssignments'])->name('perwalian.assignments.import');
        Route::get('/perwalian/assignments/template', [App\Http\Controllers\PerwalianAdminController::class, 'downloadTemplate'])->name('perwalian.assignments.template');
        Route::get('/perwalian/assignments/export', [App\Http\Controllers\PerwalianAdminController::class, 'exportAssignments'])->name('perwalian.assignments.export');
        Route::get('/perwalian/monitoring', [App\Http\Controllers\PerwalianAdminController::class, 'monitoring'])->name('perwalian.monitoring.index');
        Route::post('/perwalian/monitoring/{student}/remind', [App\Http\Controllers\PerwalianAdminController::class, 'remindStudent'])->name('perwalian.monitoring.remind');
        Route::get('/perwalian/neo-feeder', [App\Http\Controllers\NeoFeederController::class, 'index'])->name('perwalian.neo-feeder.index');
        Route::put('/perwalian/neo-feeder', [App\Http\Controllers\NeoFeederController::class, 'update'])->name('perwalian.neo-feeder.update');
        Route::post('/perwalian/neo-feeder/test', [App\Http\Controllers\NeoFeederController::class, 'testConnection'])->name('perwalian.neo-feeder.test');
        Route::post('/perwalian/neo-feeder/sync', [App\Http\Controllers\NeoFeederController::class, 'sync'])->name('perwalian.neo-feeder.sync');
        Route::post('/perwalian/neo-feeder/recalculate-ipk', [App\Http\Controllers\NeoFeederController::class, 'recalculateLocalIpk'])->name('perwalian.neo-feeder.recalculate-ipk');
        Route::post('/perwalian/neo-feeder/sync-history', [App\Http\Controllers\NeoFeederController::class, 'syncHistory'])->name('perwalian.neo-feeder.sync-history');
        Route::post('/perwalian/neo-feeder/sync-students', [App\Http\Controllers\NeoFeederController::class, 'syncStudents'])->name('perwalian.neo-feeder.sync-students');
        Route::post('/perwalian/neo-feeder/import-students', [App\Http\Controllers\NeoFeederController::class, 'importStudents'])->name('perwalian.neo-feeder.import-students');
        Route::post('/perwalian/neo-feeder/sync-thesis-titles', [App\Http\Controllers\NeoFeederController::class, 'syncThesisTitles'])->name('perwalian.neo-feeder.sync-thesis-titles');

        // Academic Period Management (Master Semester Lintas Modul)
        Route::get('/admin/academic-periods', [App\Http\Controllers\AcademicPeriodController::class, 'index'])->name('admin.academic-periods.index');
        Route::put('/admin/academic-periods/module-overrides', [App\Http\Controllers\AcademicPeriodController::class, 'updateModuleOverrides'])->name('admin.academic-periods.module-overrides');
        Route::post('/admin/academic-periods', [App\Http\Controllers\AcademicPeriodController::class, 'store'])->name('admin.academic-periods.store');
        Route::put('/admin/academic-periods/{academicPeriod}', [App\Http\Controllers\AcademicPeriodController::class, 'update'])->name('admin.academic-periods.update');
        Route::post('/admin/academic-periods/{academicPeriod}/activate', [App\Http\Controllers\AcademicPeriodController::class, 'activate'])->name('admin.academic-periods.activate');
        Route::delete('/admin/academic-periods/{academicPeriod}', [App\Http\Controllers\AcademicPeriodController::class, 'destroy'])->name('admin.academic-periods.destroy');

        // Wave Management
        Route::post('/waves/{wave}/toggle', [App\Http\Controllers\WaveController::class, 'toggle'])->name('waves.toggle');
        Route::resource('waves', App\Http\Controllers\WaveController::class)->except(['show', 'create', 'edit']);

        // WA Templates Management
        Route::get('/wa-templates', [App\Http\Controllers\WaTemplateController::class, 'index'])->name('wa-templates.index');
        Route::post('/wa-templates/toggle-global', [App\Http\Controllers\WaTemplateController::class, 'toggleGlobal'])->name('wa-templates.toggle-global');
        Route::post('/wa-templates/birthday-scope', [App\Http\Controllers\WaTemplateController::class, 'updateBirthdayScope'])->name('wa-templates.birthday-scope');
        Route::post('/wa-templates/reset-circuit', [App\Http\Controllers\WaTemplateController::class, 'resetCircuit'])->name('wa-templates.reset-circuit');
        Route::post('/wa-templates/{waTemplate}/toggle-status', [App\Http\Controllers\WaTemplateController::class, 'toggleStatus'])->name('wa-templates.toggle-status');
        Route::get('/wa-templates/{waTemplate}/edit', [App\Http\Controllers\WaTemplateController::class, 'edit'])->name('wa-templates.edit');
        Route::put('/wa-templates/{waTemplate}', [App\Http\Controllers\WaTemplateController::class, 'update'])->name('wa-templates.update');
        Route::post('/wa-templates/{waTemplate}/reset', [App\Http\Controllers\WaTemplateController::class, 'reset'])->name('wa-templates.reset');

        // Targeted WhatsApp Broadcast (Admin & Kaprodi)
        Route::get('/wa-broadcasts', [App\Http\Controllers\WaBroadcastController::class, 'index'])->name('wa-broadcasts.index');
        Route::get('/wa-broadcasts/create', [App\Http\Controllers\WaBroadcastController::class, 'create'])->name('wa-broadcasts.create');
        Route::post('/wa-broadcasts', [App\Http\Controllers\WaBroadcastController::class, 'store'])->name('wa-broadcasts.store');
        Route::post('/wa-broadcasts/preview-targets', [App\Http\Controllers\WaBroadcastController::class, 'previewTargets'])->name('wa-broadcasts.preview-targets');
        Route::post('/wa-broadcasts/test-send', [App\Http\Controllers\WaBroadcastController::class, 'testSend'])->name('wa-broadcasts.test-send');
        Route::get('/wa-broadcasts/{waBroadcast}', [App\Http\Controllers\WaBroadcastController::class, 'show'])->name('wa-broadcasts.show');
        Route::post('/wa-broadcasts/{waBroadcast}/resend-failed', [App\Http\Controllers\WaBroadcastController::class, 'resendFailed'])->name('wa-broadcasts.resend-failed');
        Route::delete('/wa-broadcasts/{waBroadcast}', [App\Http\Controllers\WaBroadcastController::class, 'destroy'])->name('wa-broadcasts.destroy');

        // Bug Reports Management (Admin & Kaprodi)
        Route::get('/admin/bug-reports', [App\Http\Controllers\BugReportController::class, 'index'])->name('admin.bug-reports.index');
        Route::post('/admin/bug-reports/toggle-feature', [App\Http\Controllers\BugReportController::class, 'toggleFeature'])->name('admin.bug-reports.toggle-feature');
        Route::patch('/admin/bug-reports/{bugReport}/status', [App\Http\Controllers\BugReportController::class, 'updateStatus'])->name('admin.bug-reports.update-status');
        Route::delete('/admin/bug-reports/{bugReport}', [App\Http\Controllers\BugReportController::class, 'destroy'])->name('admin.bug-reports.destroy');

        // System Management Module Dashboard (Admin & Kaprodi)
        Route::get('/manajemen-sistem', [App\Http\Controllers\SystemManagementController::class, 'index'])->name('system-management.index');
        Route::get('/manajemen-sistem/online-users', [App\Http\Controllers\SystemManagementController::class, 'onlineUsers'])->name('system-management.online-users');

        // LMS Unsub (Moodle) Integration (Admin & Kaprodi)
        Route::get('/manajemen-sistem/integrasi-lms', [App\Http\Controllers\LmsIntegrationController::class, 'index'])->name('system-management.lms.index');
        Route::put('/manajemen-sistem/integrasi-lms', [App\Http\Controllers\LmsIntegrationController::class, 'update'])->name('system-management.lms.update');
        Route::post('/manajemen-sistem/integrasi-lms/generate-token', [App\Http\Controllers\LmsIntegrationController::class, 'generateToken'])->name('system-management.lms.generate-token');
        Route::post('/manajemen-sistem/integrasi-lms/test', [App\Http\Controllers\LmsIntegrationController::class, 'testConnection'])->name('system-management.lms.test');
        Route::post('/manajemen-sistem/integrasi-lms/sync-perwalian', [App\Http\Controllers\LmsIntegrationController::class, 'syncPerwalian'])->name('system-management.lms.sync-perwalian');
        Route::get('/manajemen-sistem/integrasi-lms/explore/categories', [App\Http\Controllers\LmsIntegrationController::class, 'exploreCategories'])->name('system-management.lms.explore.categories');
        Route::get('/manajemen-sistem/integrasi-lms/explore/courses', [App\Http\Controllers\LmsIntegrationController::class, 'exploreCourses'])->name('system-management.lms.explore.courses');
        Route::get('/manajemen-sistem/integrasi-lms/explore/courses/{courseId}', [App\Http\Controllers\LmsIntegrationController::class, 'exploreCourseDetail'])->whereNumber('courseId')->name('system-management.lms.explore.course-detail');

        // Executive Dashboard Module (Admin & Kaprodi)
        Route::get('/eksekutif', [App\Http\Controllers\ExecutiveDashboardController::class, 'index'])->name('executive.index');
        Route::get('/eksekutif/beban-dosen', [App\Http\Controllers\ExecutiveDashboardController::class, 'workload'])->name('executive.workload');
        Route::get('/eksekutif/akreditasi', [App\Http\Controllers\ExecutiveDashboardController::class, 'accreditation'])->name('executive.accreditation');
        Route::get('/eksekutif/export/pdf', [App\Http\Controllers\ExecutiveDashboardController::class, 'exportPdf'])->name('executive.export.pdf');
        Route::get('/eksekutif/export/excel', [App\Http\Controllers\ExecutiveDashboardController::class, 'exportExcel'])->name('executive.export.excel');
        Route::get('/eksekutif/tugas-akhir/{section?}', [App\Http\Controllers\ExecutiveMonitoringController::class, 'tugasAkhir'])->name('executive.ta.index');
        Route::get('/eksekutif/mbkm/{section?}', [App\Http\Controllers\ExecutiveMonitoringController::class, 'mbkm'])->name('executive.mbkm.index');
        Route::get('/eksekutif/perwalian/{section?}', [App\Http\Controllers\ExecutiveMonitoringController::class, 'perwalian'])->name('executive.perwalian.index');
        Route::get('/eksekutif/perkuliahan/export/excel', [App\Http\Controllers\ExecutiveMonitoringController::class, 'exportPerkuliahanExcel'])->name('executive.pbm.export-excel');
        Route::get('/eksekutif/perkuliahan/export/pdf', [App\Http\Controllers\ExecutiveMonitoringController::class, 'exportPerkuliahanPdf'])->name('executive.pbm.export-pdf');
        Route::post('/eksekutif/perkuliahan/sync-audit', [App\Http\Controllers\ExecutiveMonitoringController::class, 'syncPerkuliahanAudit'])->name('executive.pbm.sync-audit');
        Route::post('/eksekutif/perkuliahan/sync-feeder', [App\Http\Controllers\ExecutiveMonitoringController::class, 'syncFeederTeaching'])->name('executive.pbm.sync-feeder');
        Route::get('/eksekutif/perkuliahan/{section?}', [App\Http\Controllers\ExecutiveMonitoringController::class, 'perkuliahan'])->name('executive.pbm.index');
        Route::get('/eksekutif/alumni-kepuasan/{section?}', [App\Http\Controllers\ExecutiveMonitoringController::class, 'alumniKepuasan'])->name('executive.alumni.index');

        // System Maintenance Mode (Admin & Kaprodi)
        Route::get('/admin/maintenance', [App\Http\Controllers\MaintenanceModeController::class, 'index'])->name('admin.maintenance.index');
        Route::put('/admin/maintenance', [App\Http\Controllers\MaintenanceModeController::class, 'update'])->name('admin.maintenance.update');

    });

    // Bug Reports Submission & My Reports (All Authenticated Users)
    Route::post('/bug-reports', [App\Http\Controllers\BugReportController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('bug-reports.store');
    Route::get('/bug-reports/my-reports', [App\Http\Controllers\BugReportController::class, 'myReports'])->name('bug-reports.my-reports');
    Route::get('/bug-reports/{bugReport}', [App\Http\Controllers\BugReportController::class, 'show'])->name('bug-reports.show');
    Route::get('/bug-reports/{bugReport}/attachment', [App\Http\Controllers\BugReportController::class, 'attachment'])->name('bug-reports.attachment');

    // Notifications
    Route::get('/notifications', [App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // PWA & Web Push Notification Subscriptions
    Route::get('/push-subscriptions/status', [App\Http\Controllers\PushSubscriptionController::class, 'status'])->name('push-subscriptions.status');
    Route::post('/push-subscriptions', [App\Http\Controllers\PushSubscriptionController::class, 'store'])->name('push-subscriptions.store');
    Route::delete('/push-subscriptions', [App\Http\Controllers\PushSubscriptionController::class, 'destroy'])->name('push-subscriptions.destroy');
    Route::post('/push-subscriptions/test', [App\Http\Controllers\PushSubscriptionController::class, 'test'])->name('push-subscriptions.test');

    // Calendar
    Route::get('/calendar', [App\Http\Controllers\CalendarController::class, 'index'])->name('calendar.index');
    Route::get('/calendar/events', [App\Http\Controllers\CalendarController::class, 'events'])->name('calendar.events');

    // Conflict Check
    Route::post('/check-dosen-availability', [App\Http\Controllers\ScheduleConflictController::class, 'checkDosenAvailability'])
        ->middleware('throttle:30,1')
        ->name('check-dosen-availability');

    // SK Dosen Pembimbing Skripsi & Surat Tugas Mandiri Dosen
    Route::get('/advisor-decrees', [App\Http\Controllers\AdvisorDecreeController::class, 'index'])->name('advisor-decrees.index');
    Route::get('/advisor-decrees/surat-tugas', [App\Http\Controllers\AdvisorDecreeController::class, 'suratTugas'])->name('advisor-decrees.surat-tugas');
    Route::post('/advisor-decrees/surat-tugas/generate', [App\Http\Controllers\AdvisorDecreeController::class, 'generateSuratTugas'])->name('advisor-decrees.generate-surat-tugas');
    Route::get('/advisor-decrees/create', [App\Http\Controllers\AdvisorDecreeController::class, 'create'])->name('advisor-decrees.create');
    Route::post('/advisor-decrees/candidates', [App\Http\Controllers\AdvisorDecreeController::class, 'candidates'])->name('advisor-decrees.candidates');
    Route::post('/advisor-decrees', [App\Http\Controllers\AdvisorDecreeController::class, 'store'])->name('advisor-decrees.store');
    Route::get('/advisor-decrees/{advisorDecree}', [App\Http\Controllers\AdvisorDecreeController::class, 'show'])->name('advisor-decrees.show');
    Route::get('/advisor-decrees/{advisorDecree}/pdf', [App\Http\Controllers\AdvisorDecreeController::class, 'pdf'])->name('advisor-decrees.pdf');
    Route::delete('/advisor-decrees/{advisorDecree}', [App\Http\Controllers\AdvisorDecreeController::class, 'destroy'])->name('advisor-decrees.destroy');

    // Modul Pengelolaan Alumni (Fase 1)
    Route::get('/alumni/dashboard', [App\Http\Controllers\AlumniController::class, 'dashboard'])->name('alumni.dashboard');
    Route::get('/alumni', [App\Http\Controllers\AlumniController::class, 'index'])->name('alumni.index');
    Route::get('/alumni/my-profile', [App\Http\Controllers\AlumniController::class, 'myProfile'])->name('alumni.my-profile');
    Route::post('/alumni/my-profile', [App\Http\Controllers\AlumniController::class, 'updateMyProfile'])->name('alumni.my-profile.update');
    Route::post('/alumni/careers', [App\Http\Controllers\AlumniController::class, 'storeCareer'])->name('alumni.careers.store');
    Route::delete('/alumni/careers/{career}', [App\Http\Controllers\AlumniController::class, 'destroyCareer'])->name('alumni.careers.destroy');
    Route::get('/alumni/analytics', [App\Http\Controllers\AlumniController::class, 'analytics'])->name('alumni.analytics');
    Route::post('/alumni/sync-graduates', [App\Http\Controllers\AlumniController::class, 'syncGraduates'])->name('alumni.sync-graduates');
    Route::get('/alumni/import-template', [App\Http\Controllers\AlumniController::class, 'downloadImportTemplate'])->name('alumni.import-template');
    Route::post('/alumni/import', [App\Http\Controllers\AlumniController::class, 'importExcel'])->name('alumni.import');
    Route::get('/alumni/export/excel', [App\Http\Controllers\AlumniController::class, 'exportExcel'])->name('alumni.export-excel');
    Route::get('/alumni/export/pdf', [App\Http\Controllers\AlumniController::class, 'exportPdf'])->name('alumni.export-pdf');
    Route::post('/alumni', [App\Http\Controllers\AlumniController::class, 'store'])->name('alumni.store');
    Route::put('/alumni/{alumni}', [App\Http\Controllers\AlumniController::class, 'update'])->name('alumni.update');
    Route::delete('/alumni/{alumni}', [App\Http\Controllers\AlumniController::class, 'destroy'])->name('alumni.destroy');

    // Modul Tracer Study & Survei Kepuasan Pengguna
    Route::get('/tracer-study/dashboard', [App\Http\Controllers\TracerStudyController::class, 'dashboard'])->name('tracer-study.dashboard');
    Route::get('/tracer-study', [App\Http\Controllers\TracerStudyController::class, 'index'])->name('tracer-study.index');
    Route::get('/tracer-study/kuesioner', [App\Http\Controllers\TracerStudyController::class, 'questionnaire'])->name('tracer-study.questionnaire');
    Route::post('/tracer-study/kuesioner', [App\Http\Controllers\TracerStudyController::class, 'submitQuestionnaire'])->name('tracer-study.questionnaire.submit');
    Route::get('/tracer-study/survei-pengguna', [App\Http\Controllers\TracerStudyController::class, 'employerSurveys'])->name('tracer-study.employer-surveys');
    Route::get('/tracer-study/kelola-survei', [App\Http\Controllers\SatisfactionSurveyQuestionController::class, 'index'])->name('tracer-study.manage-surveys.index');
    Route::post('/tracer-study/kelola-survei', [App\Http\Controllers\SatisfactionSurveyQuestionController::class, 'store'])->name('tracer-study.manage-surveys.store');
    Route::post('/tracer-study/kelola-survei/scale', [App\Http\Controllers\SatisfactionSurveyQuestionController::class, 'bulkUpdateScale'])->name('tracer-study.manage-surveys.bulk-scale');
    Route::post('/tracer-study/kelola-survei/toggle-reminder', [App\Http\Controllers\SatisfactionSurveyQuestionController::class, 'toggleReminder'])->name('tracer-study.manage-surveys.toggle-reminder');
    Route::post('/tracer-study/kelola-survei/toggle-mahasiswa-reminder', [App\Http\Controllers\SatisfactionSurveyQuestionController::class, 'toggleMahasiswaReminder'])->name('tracer-study.manage-surveys.toggle-mahasiswa-reminder');
    Route::post('/tracer-study/kelola-survei/toggle-mitra-reminder', [App\Http\Controllers\SatisfactionSurveyQuestionController::class, 'toggleMitraReminder'])->name('tracer-study.manage-surveys.toggle-mitra-reminder');
    Route::post('/tracer-study/kelola-survei/toggle-seminar-defense-gate', [App\Http\Controllers\SatisfactionSurveyQuestionController::class, 'toggleSeminarDefenseGate'])->name('tracer-study.manage-surveys.toggle-seminar-defense-gate');
    Route::post('/tracer-study/survei-pengguna/remind/{dosen}', [App\Http\Controllers\TracerStudyController::class, 'remindDosenSurvey'])->name('tracer-study.remind-dosen');
    Route::post('/tracer-study/survei-pengguna/remind-mahasiswa/{mahasiswa}', [App\Http\Controllers\TracerStudyController::class, 'remindMahasiswaSurvey'])->name('tracer-study.remind-mahasiswa');
    Route::put('/tracer-study/kelola-survei/{question}', [App\Http\Controllers\SatisfactionSurveyQuestionController::class, 'update'])->name('tracer-study.manage-surveys.update');
    Route::patch('/tracer-study/kelola-survei/{question}/toggle', [App\Http\Controllers\SatisfactionSurveyQuestionController::class, 'toggle'])->name('tracer-study.manage-surveys.toggle');
    Route::delete('/tracer-study/kelola-survei/{question}', [App\Http\Controllers\SatisfactionSurveyQuestionController::class, 'destroy'])->name('tracer-study.manage-surveys.destroy');
    Route::get('/tracer-study/survei-kepuasan/{category}/isi', [App\Http\Controllers\TracerStudyController::class, 'satisfactionForm'])->name('tracer-study.satisfaction.form');
    Route::get('/tracer-study/survei-kepuasan/{category}/export-excel', [App\Http\Controllers\TracerStudyController::class, 'exportSatisfactionExcel'])->name('tracer-study.satisfaction.export-excel');
    Route::get('/tracer-study/survei-kepuasan/{category}/import-template', [App\Http\Controllers\TracerStudyController::class, 'downloadSatisfactionImportTemplate'])->name('tracer-study.satisfaction.import-template');
    Route::post('/tracer-study/survei-kepuasan/{category}/import', [App\Http\Controllers\TracerStudyController::class, 'importSatisfactionExcel'])->name('tracer-study.satisfaction.import');
    Route::post('/tracer-study/survei-kepuasan/{category}', [App\Http\Controllers\TracerStudyController::class, 'submitSatisfactionSurvey'])->name('tracer-study.satisfaction.submit');
    Route::delete('/tracer-study/survei-pengguna/{survey}', [App\Http\Controllers\TracerStudyController::class, 'destroyEmployerSurvey'])->name('tracer-study.employer-surveys.destroy');
    Route::post('/tracer-study/import', [App\Http\Controllers\TracerStudyController::class, 'importExcel'])->name('tracer-study.import');
    Route::get('/tracer-study/import-template', [App\Http\Controllers\TracerStudyController::class, 'downloadImportTemplate'])->name('tracer-study.import-template');
    Route::get('/tracer-study/export/excel', [App\Http\Controllers\TracerStudyController::class, 'exportExcel'])->name('tracer-study.export-excel');
    Route::get('/tracer-study/export/pdf', [App\Http\Controllers\TracerStudyController::class, 'exportPdf'])->name('tracer-study.export-pdf');
    Route::get('/tracer-study/{response}/edit', [App\Http\Controllers\TracerStudyController::class, 'edit'])->name('tracer-study.edit');
    Route::put('/tracer-study/{response}', [App\Http\Controllers\TracerStudyController::class, 'update'])->name('tracer-study.update');
    Route::post('/tracer-study/{response}/verify', [App\Http\Controllers\TracerStudyController::class, 'verify'])->name('tracer-study.verify');
    Route::delete('/tracer-study/{response}', [App\Http\Controllers\TracerStudyController::class, 'destroy'])->name('tracer-study.destroy');
});

// Clear Cache & Migrate Endpoint (Restricted to Admin direct navigation or valid DEPLOY_SECRET_KEY via X-Deploy-Key header / query)
Route::match(['get', 'post'], '/clear-cache', function (\Illuminate\Http\Request $request) {
    $isAdmin = auth()->check() && auth()->user()->role === 'admin';
    $deployKey = (string) config('app.deploy_secret_key', '');
    $providedKey = (string) ($request->header('X-Deploy-Key') ?: $request->query('key', ''));
    $hasValidKey = $deployKey !== '' && $providedKey !== '' && hash_equals($deployKey, $providedKey);

    if (!$isAdmin && !$hasValidKey) {
        abort(403, 'Unauthorized access to cache clear');
    }

    // Block cross-site / same-site GET-CSRF subresource triggers when relying on browser Admin cookie
    if (!$hasValidKey && $request->isMethod('get')) {
        $secFetchSite = strtolower((string) $request->header('Sec-Fetch-Site', ''));
        $secFetchMode = strtolower((string) $request->header('Sec-Fetch-Mode', ''));
        $refererHost = parse_url((string) $request->header('Referer', ''), PHP_URL_HOST);

        if (in_array($secFetchSite, ['cross-site', 'same-site'], true)) {
            abort(403, 'Cross-site cache clear request blocked.');
        }

        if ($secFetchMode !== '' && !in_array($secFetchMode, ['navigate', 'same-origin'], true)) {
            abort(403, 'Cross-site cache clear request blocked.');
        }

        if ($refererHost && strcasecmp($refererHost, $request->getHost()) !== 0) {
            abort(403, 'Cross-origin referer on cache clear request blocked.');
        }
    }

    try {
        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
        \Illuminate\Support\Facades\Artisan::call('view:clear');
        \Illuminate\Support\Facades\Artisan::call('route:clear');
        \Illuminate\Support\Facades\Artisan::call('config:clear');

        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }

        $clearedViews = 0;
        $viewFiles = glob(storage_path('framework/views/*.php'));
        if ($viewFiles) {
            foreach ($viewFiles as $file) {
                if (is_file($file)) {
                    @unlink($file);
                    $clearedViews++;
                }
            }
        }

        $gitPullOutput = null;
        if ($request->has('pull')) {
            if (function_exists('shell_exec')) {
                $gitPullOutput = @shell_exec('git pull origin main 2>&1');
            } elseif (function_exists('exec')) {
                $lines = [];
                @exec('git pull origin main 2>&1', $lines);
                $gitPullOutput = implode("\n", $lines);
            } else {
                $gitPullOutput = 'shell_exec & exec are disabled in php.ini on this hosting.';
            }
        }

        if (file_exists(base_path('build/manifest.json'))) {
            if (!file_exists(public_path('build'))) {
                @mkdir(public_path('build'), 0755, true);
            }
            if (!file_exists(public_path('build/assets'))) {
                @mkdir(public_path('build/assets'), 0755, true);
            }
            @copy(base_path('build/manifest.json'), public_path('build/manifest.json'));
            $sourceAssets = glob(base_path('build/assets/*')) ?: [];
            $activeBasenames = [];
            foreach ($sourceAssets as $asset) {
                if (is_file($asset)) {
                    $name = basename($asset);
                    $activeBasenames[$name] = true;
                    @copy($asset, public_path('build/assets/' . $name));
                }
            }
            if (!empty($activeBasenames)) {
                foreach (glob(public_path('build/assets/*')) ?: [] as $existing) {
                    if (is_file($existing) && !isset($activeBasenames[basename($existing)])) {
                        @unlink($existing);
                    }
                }
            }
        }

        // Sync static assets (images, logos, stamps) to public_path() (especially for cPanel/shared hosting with separate public_html)
        if (!file_exists(public_path('images'))) {
            @mkdir(public_path('images'), 0755, true);
        }
        $staticImagesToSync = [
            'public/images/stempel_fasilkom.png' => ['images/stempel_fasilkom.png', 'stempel_fasilkom.png'],
            'public/logo_unsub.png' => ['logo_unsub.png', 'images/logo_unsub.png'],
            'public/manifest.json' => ['manifest.json'],
            'public/sw.js' => ['sw.js'],
            'public/offline.html' => ['offline.html'],
        ];
        foreach ($staticImagesToSync as $srcRel => $destRels) {
            $srcPath = base_path($srcRel);
            if (file_exists($srcPath)) {
                foreach ($destRels as $destRel) {
                    $destPath = public_path($destRel);
                    $destDir = dirname($destPath);
                    if (!file_exists($destDir)) {
                        @mkdir($destDir, 0755, true);
                    }
                    @copy($srcPath, $destPath);
                }
            }
        }

        $migrationOutput = null;
        if ($request->has('migrate')) {
            \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            $migrationOutput = trim(\Illuminate\Support\Facades\Artisan::output());
        }

        $seederOutput = null;
        if ($request->has('seed_mbkm_conversions')) {
            \Illuminate\Support\Facades\Artisan::call('db:seed', [
                '--class' => 'Database\\Seeders\\MbkmCourseConversionSeeder',
                '--force' => true,
            ]);
            $seederOutput = trim(\Illuminate\Support\Facades\Artisan::output());
        }

        // Recompile all views fresh so hosting serves updated templates
        \Illuminate\Support\Facades\Artisan::call('view:cache');
        $viewCacheOutput = trim(\Illuminate\Support\Facades\Artisan::output());

        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Semua cache berhasil dibersihkan, OPcache di-reset, dan views berhasil dikompilasi ulang!',
            'cleared_views_count' => $clearedViews,
            'view_cache_output' => $viewCacheOutput,
            'opcache_reset_executed' => function_exists('opcache_reset'),
            'public_manifest_exists' => file_exists(public_path('build/manifest.json')),
            'git_pull_output' => $gitPullOutput,
            'migration_output' => $migrationOutput,
            'seeder_output' => $seederOutput,
            'timestamp' => now()->toIso8601String(),
        ]);
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::error('Clear cache endpoint error: ' . $e->getMessage());
        return response()->json([
            'status' => 'error',
            'message' => 'Terjadi kesalahan saat membersihkan cache.',
        ], 500);
    }
})->middleware('throttle:5,1')->name('system.clear-cache');

require __DIR__ . '/auth.php';

