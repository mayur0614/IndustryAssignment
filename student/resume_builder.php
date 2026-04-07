<?php
/**
 * student/resume_builder.php — Module 8: Resume Builder
 * Structured form with live preview + printable PDF output
 */
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireStudent();

$studentId = $_SESSION['student_id'];
$success = $error = '';

// Fetch student
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param('i', $studentId);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch existing resume data
$stmt = $conn->prepare("SELECT * FROM resume_data WHERE student_id = ?");
$stmt->bind_param('i', $studentId);
$stmt->execute();
$resume = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Save resume data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $objective = sanitize($_POST['objective'] ?? '');
    $languages = sanitize($_POST['languages'] ?? '');
    $education = json_encode(array_values(array_filter($_POST['education'] ?? [], fn($e) => !empty($e['degree']))));
    $work_exp  = json_encode(array_values(array_filter($_POST['work'] ?? [], fn($w) => !empty($w['company']))));
    $projects  = json_encode(array_values(array_filter($_POST['projects'] ?? [], fn($p) => !empty($p['title']))));
    $certs     = json_encode(array_values(array_filter($_POST['certs'] ?? [], fn($c) => !empty($c['name']))));

    if ($resume) {
        $stmt = $conn->prepare("UPDATE resume_data SET objective=?, education=?, work_exp=?, projects=?, certifications=?, languages=? WHERE student_id=?");
        $stmt->bind_param('ssssssi', $objective, $education, $work_exp, $projects, $certs, $languages, $studentId);
    } else {
        $stmt = $conn->prepare("INSERT INTO resume_data (student_id, objective, education, work_exp, projects, certifications, languages) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param('issssss', $studentId, $objective, $education, $work_exp, $projects, $certs, $languages);
    }
    $stmt->execute();
    $stmt->close();
    $success = 'Resume saved!';
    logActivity($conn, $studentId, 'student', 'Updated resume builder');
    // Refresh
    $stmt = $conn->prepare("SELECT * FROM resume_data WHERE student_id = ?");
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $resume = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$edu   = $resume ? json_decode($resume['education'] ?? '[]', true) : [];
$work  = $resume ? json_decode($resume['work_exp'] ?? '[]', true) : [];
$proj  = $resume ? json_decode($resume['projects'] ?? '[]', true) : [];
$certs = $resume ? json_decode($resume['certifications'] ?? '[]', true) : [];
$unread = getUnreadCount($conn, $studentId, 'student');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resume Builder — InternHub</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
    #resumePreview { font-family: 'Georgia', serif; font-size: 0.9rem; background: #fff; color: #000; padding: 30px; border: 1px solid #ddd; min-height: 600px; }
    #resumePreview h2 { font-size: 1.4rem; border-bottom: 2px solid #6c63ff; margin-bottom: 4px; }
    #resumePreview h3 { font-size: 1rem; color: #6c63ff; margin-top: 0; margin-bottom: 2px; }
    #resumePreview .section { margin-bottom: 14px; }
    @media print { nav, .no-print { display:none; } body { margin:0; } #resumePreview { border:none; } }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg no-print">
    <div class="container">
        <a class="navbar-brand" href="../index.php">🎓 InternHub <span class="dot"></span></a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto gap-1 align-items-center">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">📊 Dashboard</a></li>
                <li class="nav-item"><a class="nav-link active" href="resume_builder.php">📄 Resume Builder</a></li>
                <li class="nav-item"><a class="nav-link" href="notifications.php">🔔 <?php if ($unread): ?><span class="badge bg-danger"><?= $unread ?></span><?php endif; ?></a></li>
                <li class="nav-item"><a class="nav-link logout-link" href="logout.php">🚪 Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container-fluid py-4 no-print">
    <?php if ($success): ?><div class="alert alert-success">✅ <?= $success ?></div><?php endif; ?>

    <div class="row g-4">
        <!-- Form Panel -->
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">📝 Build Your Resume</span>
                    <div>
                        <button class="btn btn-sm btn-outline-primary me-2" onclick="updatePreview()">🔄 Preview</button>
                        <button class="btn btn-sm btn-success" onclick="window.print()">🖨️ Print / PDF</button>
                    </div>
                </div>
                <div class="card-body" style="max-height:80vh; overflow-y:auto;">
                    <form method="POST" id="resumeForm">
                        <!-- Objective -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">🎯 Career Objective</label>
                            <textarea name="objective" class="form-control" rows="3" id="f_obj" oninput="updatePreview()" placeholder="Brief career objective..."><?= htmlspecialchars($resume['objective'] ?? '') ?></textarea>
                        </div>

                        <!-- Education -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">🎓 Education</label>
                            <div id="eduList">
                                <?php foreach (($edu ?: [['degree'=>'','institution'=>'','year'=>'','gpa'=>'']]) as $i => $e): ?>
                                <div class="edu-entry border rounded p-2 mb-2">
                                    <div class="row g-2">
                                        <div class="col-6"><input type="text" name="education[<?=$i?>][degree]" class="form-control form-control-sm" placeholder="Degree" value="<?= htmlspecialchars($e['degree']??'') ?>" oninput="updatePreview()"></div>
                                        <div class="col-6"><input type="text" name="education[<?=$i?>][institution]" class="form-control form-control-sm" placeholder="Institution" value="<?= htmlspecialchars($e['institution']??'') ?>" oninput="updatePreview()"></div>
                                        <div class="col-6"><input type="text" name="education[<?=$i?>][year]" class="form-control form-control-sm" placeholder="Year" value="<?= htmlspecialchars($e['year']??'') ?>" oninput="updatePreview()"></div>
                                        <div class="col-6"><input type="text" name="education[<?=$i?>][gpa]" class="form-control form-control-sm" placeholder="GPA/%" value="<?= htmlspecialchars($e['gpa']??'') ?>" oninput="updatePreview()"></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addEntry('edu')">+ Add Education</button>
                        </div>

                        <!-- Work Experience -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">💼 Work / Internship Experience</label>
                            <div id="workList">
                                <?php foreach (($work ?: [['company'=>'','role'=>'','start'=>'','end'=>'','desc'=>'']]) as $i => $w): ?>
                                <div class="work-entry border rounded p-2 mb-2">
                                    <div class="row g-2">
                                        <div class="col-6"><input type="text" name="work[<?=$i?>][company]" class="form-control form-control-sm" placeholder="Company" value="<?= htmlspecialchars($w['company']??'') ?>" oninput="updatePreview()"></div>
                                        <div class="col-6"><input type="text" name="work[<?=$i?>][role]" class="form-control form-control-sm" placeholder="Role" value="<?= htmlspecialchars($w['role']??'') ?>" oninput="updatePreview()"></div>
                                        <div class="col-6"><input type="text" name="work[<?=$i?>][start]" class="form-control form-control-sm" placeholder="Start (e.g. Jun 2024)" value="<?= htmlspecialchars($w['start']??'') ?>" oninput="updatePreview()"></div>
                                        <div class="col-6"><input type="text" name="work[<?=$i?>][end]" class="form-control form-control-sm" placeholder="End / Present" value="<?= htmlspecialchars($w['end']??'') ?>" oninput="updatePreview()"></div>
                                        <div class="col-12"><textarea name="work[<?=$i?>][desc]" class="form-control form-control-sm" rows="2" placeholder="Key responsibilities..." oninput="updatePreview()"><?= htmlspecialchars($w['desc']??'') ?></textarea></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addEntry('work')">+ Add Experience</button>
                        </div>

                        <!-- Projects -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">🚀 Projects</label>
                            <div id="projList">
                                <?php foreach (($proj ?: [['title'=>'','tech'=>'','desc'=>'','link'=>'']]) as $i => $p): ?>
                                <div class="proj-entry border rounded p-2 mb-2">
                                    <div class="row g-2">
                                        <div class="col-6"><input type="text" name="projects[<?=$i?>][title]" class="form-control form-control-sm" placeholder="Project Title" value="<?= htmlspecialchars($p['title']??'') ?>" oninput="updatePreview()"></div>
                                        <div class="col-6"><input type="text" name="projects[<?=$i?>][tech]" class="form-control form-control-sm" placeholder="Tech Stack" value="<?= htmlspecialchars($p['tech']??'') ?>" oninput="updatePreview()"></div>
                                        <div class="col-12"><textarea name="projects[<?=$i?>][desc]" class="form-control form-control-sm" rows="2" placeholder="Description..." oninput="updatePreview()"><?= htmlspecialchars($p['desc']??'') ?></textarea></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addEntry('proj')">+ Add Project</button>
                        </div>

                        <!-- Skills & Languages -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">💡 Languages / Extra Skills</label>
                            <input type="text" name="languages" class="form-control" id="f_lang" value="<?= htmlspecialchars($resume['languages'] ?? '') ?>" placeholder="English, Hindi, Marathi" oninput="updatePreview()">
                        </div>

                        <button type="submit" class="btn btn-primary w-100">💾 Save Resume</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Live Preview -->
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header fw-semibold">👁️ Live Preview</div>
                <div class="card-body p-0">
                    <div id="resumePreview">
                        <h1 style="font-size:1.6rem; margin-bottom:2px;"><?= htmlspecialchars($student['name']) ?></h1>
                        <p style="color:#555; margin:0;"><?= htmlspecialchars($student['email']) ?> | <?= htmlspecialchars($student['phone']) ?></p>
                        <?php if ($student['college']): ?><p style="color:#555; margin:0;">🏫 <?= htmlspecialchars($student['college']) ?></p><?php endif; ?>
                        <hr>
                        <div class="section" id="prev_obj">
                            <?php if (!empty($resume['objective'])): ?><h2>Objective</h2><p><?= nl2br(htmlspecialchars($resume['objective'])) ?></p><?php endif; ?>
                        </div>
                        <div class="section" id="prev_edu">
                            <?php if (!empty($edu)): ?>
                            <h2>Education</h2>
                            <?php foreach ($edu as $e): if (empty($e['degree'])) continue; ?>
                            <div><h3><?= htmlspecialchars($e['degree']) ?> — <?= htmlspecialchars($e['institution'] ?? '') ?></h3>
                            <small><?= htmlspecialchars($e['year'] ?? '') ?><?= !empty($e['gpa']) ? ' | GPA: ' . htmlspecialchars($e['gpa']) : '' ?></small></div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <div class="section" id="prev_work">
                            <?php if (!empty($work)): ?>
                            <h2>Experience</h2>
                            <?php foreach ($work as $w): if (empty($w['company'])) continue; ?>
                            <div><h3><?= htmlspecialchars($w['role'] ?? '') ?> at <?= htmlspecialchars($w['company']) ?></h3>
                            <small><?= htmlspecialchars($w['start'] ?? '') ?> – <?= htmlspecialchars($w['end'] ?? '') ?></small>
                            <p style="margin-top:3px;"><?= nl2br(htmlspecialchars($w['desc'] ?? '')) ?></p></div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <div class="section" id="prev_proj">
                            <?php if (!empty($proj)): ?>
                            <h2>Projects</h2>
                            <?php foreach ($proj as $p): if (empty($p['title'])) continue; ?>
                            <div><h3><?= htmlspecialchars($p['title']) ?> <small style="color:#888;">(<?= htmlspecialchars($p['tech'] ?? '') ?>)</small></h3>
                            <p><?= nl2br(htmlspecialchars($p['desc'] ?? '')) ?></p></div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <div class="section" id="prev_skills">
                            <h2>Skills</h2>
                            <p><?= htmlspecialchars($student['skills']) ?></p>
                            <?php if (!empty($resume['languages'])): ?><p><strong>Languages:</strong> <?= htmlspecialchars($resume['languages']) ?></p><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/main.js"></script>
<script>
let eduCount = <?= count($edu) ?: 1 ?>;
let workCount = <?= count($work) ?: 1 ?>;
let projCount = <?= count($proj) ?: 1 ?>;

function addEntry(type) {
    if (type === 'edu') {
        const i = eduCount++;
        document.getElementById('eduList').insertAdjacentHTML('beforeend', `
        <div class="edu-entry border rounded p-2 mb-2">
          <div class="row g-2">
            <div class="col-6"><input type="text" name="education[${i}][degree]" class="form-control form-control-sm" placeholder="Degree" oninput="updatePreview()"></div>
            <div class="col-6"><input type="text" name="education[${i}][institution]" class="form-control form-control-sm" placeholder="Institution" oninput="updatePreview()"></div>
            <div class="col-6"><input type="text" name="education[${i}][year]" class="form-control form-control-sm" placeholder="Year" oninput="updatePreview()"></div>
            <div class="col-6"><input type="text" name="education[${i}][gpa]" class="form-control form-control-sm" placeholder="GPA/%" oninput="updatePreview()"></div>
          </div>
        </div>`);
    } else if (type === 'work') {
        const i = workCount++;
        document.getElementById('workList').insertAdjacentHTML('beforeend', `
        <div class="work-entry border rounded p-2 mb-2">
          <div class="row g-2">
            <div class="col-6"><input type="text" name="work[${i}][company]" class="form-control form-control-sm" placeholder="Company" oninput="updatePreview()"></div>
            <div class="col-6"><input type="text" name="work[${i}][role]" class="form-control form-control-sm" placeholder="Role" oninput="updatePreview()"></div>
            <div class="col-6"><input type="text" name="work[${i}][start]" class="form-control form-control-sm" placeholder="Start" oninput="updatePreview()"></div>
            <div class="col-6"><input type="text" name="work[${i}][end]" class="form-control form-control-sm" placeholder="End" oninput="updatePreview()"></div>
            <div class="col-12"><textarea name="work[${i}][desc]" class="form-control form-control-sm" rows="2" placeholder="Responsibilities..." oninput="updatePreview()"></textarea></div>
          </div>
        </div>`);
    } else if (type === 'proj') {
        const i = projCount++;
        document.getElementById('projList').insertAdjacentHTML('beforeend', `
        <div class="proj-entry border rounded p-2 mb-2">
          <div class="row g-2">
            <div class="col-6"><input type="text" name="projects[${i}][title]" class="form-control form-control-sm" placeholder="Title" oninput="updatePreview()"></div>
            <div class="col-6"><input type="text" name="projects[${i}][tech]" class="form-control form-control-sm" placeholder="Tech" oninput="updatePreview()"></div>
            <div class="col-12"><textarea name="projects[${i}][desc]" class="form-control form-control-sm" rows="2" placeholder="Description" oninput="updatePreview()"></textarea></div>
          </div>
        </div>`);
    }
}

function updatePreview() {
    // Objective
    const obj = document.getElementById('f_obj')?.value || '';
    document.getElementById('prev_obj').innerHTML = obj ? `<h2>Objective</h2><p>${obj.replace(/\n/g,'<br>')}</p>` : '';

    // Education
    const eduEntries = document.querySelectorAll('.edu-entry');
    let eduHtml = '';
    eduEntries.forEach(entry => {
        const inputs = entry.querySelectorAll('input');
        const deg = inputs[0]?.value, inst = inputs[1]?.value, yr = inputs[2]?.value, gpa = inputs[3]?.value;
        if (deg) eduHtml += `<div><h3>${deg} — ${inst||''}</h3><small>${yr||''}${gpa ? ' | GPA: '+gpa : ''}</small></div>`;
    });
    document.getElementById('prev_edu').innerHTML = eduHtml ? `<h2>Education</h2>${eduHtml}` : '';

    // Work
    const workEntries = document.querySelectorAll('.work-entry');
    let workHtml = '';
    workEntries.forEach(entry => {
        const inputs = entry.querySelectorAll('input, textarea');
        const co = inputs[0]?.value, role = inputs[1]?.value, st = inputs[2]?.value, en = inputs[3]?.value, desc = inputs[4]?.value;
        if (co) workHtml += `<div><h3>${role||''} at ${co}</h3><small>${st||''} – ${en||''}</small><p style="margin-top:3px;">${(desc||'').replace(/\n/g,'<br>')}</p></div>`;
    });
    document.getElementById('prev_work').innerHTML = workHtml ? `<h2>Experience</h2>${workHtml}` : '';

    // Projects
    const projEntries = document.querySelectorAll('.proj-entry');
    let projHtml = '';
    projEntries.forEach(entry => {
        const inputs = entry.querySelectorAll('input, textarea');
        const title = inputs[0]?.value, tech = inputs[1]?.value, desc = inputs[2]?.value;
        if (title) projHtml += `<div><h3>${title} <small style="color:#888;">(${tech||''})</small></h3><p>${(desc||'').replace(/\n/g,'<br>')}</p></div>`;
    });
    document.getElementById('prev_proj').innerHTML = projHtml ? `<h2>Projects</h2>${projHtml}` : '';
}
</script>
</body>
</html>
