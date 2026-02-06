<?php 
session_start();
include("auth.php");
include("db.php");

$institute = $_SESSION['institute'];
$selected_university = $institute['university'] ?? 'Institute';
$logo_url = $institute['university_logo'] ?? 'https://interndesire.com/logo.png';
$email = $institute['email'];

// Fetch exams based on session email
$exam_query = mysqli_query($conn, "SELECT id, title FROM exams WHERE email='$email'");
$exam_options = [];
$valid_exam_ids = [];

while ($exam = mysqli_fetch_assoc($exam_query)) {
    $exam_options[] = $exam;
    $valid_exam_ids[] = $exam['id'];
}

$selected_exam_id = '';
$exam_meta = [];
$results = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['exam_id'])) {
    $selected_exam_id = mysqli_real_escape_string($conn, $_POST['exam_id']);

    // ✅ Verify exam_id belongs to this email
    $exam_check = mysqli_query($conn, "SELECT * FROM exams WHERE id='$selected_exam_id' AND email='$email'");
    
    if (mysqli_num_rows($exam_check) > 0) {
        $exam_meta = mysqli_fetch_assoc($exam_check);

        // ✅ Fetch results only if exam_id is valid and belongs to logged-in institute
        $results = mysqli_query($conn, "
            SELECT c.name, c.email, c.student_id, r.score, r.result_status, s.submission_time
            FROM results r,
                 candidates c,
                 submissions s
            WHERE r.exam_id = '$selected_exam_id'
              AND c.student_id = r.candidate_id
              AND c.exam_id = r.exam_id
              AND s.candidate_id = c.student_id
              AND s.exam_id = r.exam_id
        ");
    } else {
        // ❌ Invalid exam_id or not belonging to this email
        $selected_exam_id = '';
        $exam_meta = [];
        $results = false;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Academic Result Portal - InternDesire</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f9fafc;
            font-family: 'Segoe UI', sans-serif;
        }

        .container {
            max-width: 1000px;
            margin-top: 40px;
        }

        .form-label {
            font-weight: 600;
        }

        .pdf-btn {
            background-color: #004aad;
            color: white;
        }

        .pdf-btn:hover {
            background-color: #003a87;
        }

        .university-header img {
            max-height: 70px;
            margin-bottom: 10px;
            max-width: 150px;
        }

        .university-header h3 {
            margin: 0;
            color: #004aad;
        }

        footer {
            text-align: center;
            font-size: 13px;
            color: #888;
            margin-top: 40px;
        }

        .brand-note {
            font-size: 12px;
            color: #666;
            text-align: center;
            margin-top: 12px;
        }

        @media print {
            body {
                background: #fff !important;
                color: #000;
            }

            header, form, .pdf-btn, .hide-on-print {
                display: none !important;
            }

            @page {
                size: A4 portrait;
                margin: 20mm;
            }

            .print-area {
                margin-top: 20px;
            }

            .table-responsive {
                overflow: visible !important;
            }

            .table {
                width: 100% !important;
                font-size: 11px;
                border-collapse: collapse;
            }

            .table th, .table td {
                padding: 6px 8px;
                border: 1px solid #000 !important;
                text-align: center;
            }

            .card, .card-body {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
            }

            footer {
                display: block;
                position: fixed;
                bottom: 0;
                left: 0;
                width: 100%;
                font-size: 10px;
                color: #555;
                text-align: center;
                border-top: 1px solid #ccc;
                padding-top: 5px;
            }

            .brand-note {
                display: block !important;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <!-- Modern Academic Header -->
    <header class="text-center py-4 mb-4 border-bottom hide-on-print" style="background: linear-gradient(to right, #e6f0ff, #f2f8ff); border-radius: 8px;">
        <img src="https://interndesire.com/logo.png" alt="InternDesire Logo" style="max-height: 60px;" class="mb-2">
        <h2 class="mb-1 fw-bold text-dark">InternDesire Result Portal</h2>
        <p class="mb-0 text-secondary fw-semibold fst-italic" style="font-size: 15px;">Powering Your Vision</p>
    </header>

    <!-- Show exam selection only if exams exist -->
    <?php if (!empty($exam_options)): ?>
        <form method="POST" class="card shadow-sm p-4 mb-4 hide-on-print border-0">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Select Exam</label>
                    <select class="form-select" name="exam_id" onchange="this.form.submit()" required>
                        <option value="">Choose Exam</option>
                        <?php foreach ($exam_options as $exam): ?>
                            <option value="<?= $exam['id'] ?>" <?= ($exam['id'] == $selected_exam_id) ? 'selected' : '' ?>>
                                <?= $exam['title'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </form>
    <?php else: ?>
        <div class="alert alert-info text-center">No exams available for your institute or designed by you.</div>
    <?php endif; ?>

    <?php if ($results && mysqli_num_rows($results) > 0): ?>
        <div class="print-area">
            <div class="university-header text-center mb-3">
                <?php if (!empty($logo_url)): ?>
                    <img src="<?= $logo_url ?>" alt="University Logo" id="universityLogo">
                <?php endif; ?>
                <h3><?= $selected_university ?></h3>
            </div>

            <h5 class="text-center mb-1">Exam Results: <strong><?= $exam_meta['title'] ?? '' ?></strong></h5>
            <p class="text-center mb-2"><strong>Test Window:</strong> <?= $exam_meta['available_from'] ?> to <?= $exam_meta['available_to'] ?> | <strong>Max Marks:</strong> <?= $exam_meta['total_marks'] ?></p>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover" id="resultTable">
                    <thead class="table-primary text-center">
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Student ID</th>
                            <th>Submission Time</th>
                            <th>Score</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1; while ($row = mysqli_fetch_assoc($results)): ?>
                            <tr class="text-center">
                                <td><?= $i++ ?></td>
                                <td><?= $row['name'] ?></td>
                                <td><?= $row['email'] ?></td>
                                <td><?= $row['student_id'] ?></td>
                                <td><?= $row['submission_time'] ? date('Y-m-d H:i:s', strtotime($row['submission_time'])) : '-' ?></td>
                                <td><?= $row['score'] ?></td>
                                <td><?= $row['result_status'] ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <p class="brand-note">Note: This result sheet is system generated by <strong>InternDesire Exam Portal</strong>.</p>
        </div>

        <div class="text-center mt-3 hide-on-print">
            <button class="btn pdf-btn" onclick="window.print()">🖨️ Print / Save as PDF</button>
        </div>
    <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $selected_exam_id): ?>
        <div class="alert alert-warning text-center">No results found for this exam.</div>
    <?php endif; ?>
</div>

<footer>
    &copy; <?= date('Y') ?> InternDesire | Powering Your Vision.
</footer>
</body>
</html>
