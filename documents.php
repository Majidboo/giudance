<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$host = "localhost";
$user = "root";
$pass = "";
$db   = "mcst_guidance";
$conn = new mysqli($host, $user, $pass, $db);

// Handle File Upload Logic
if (isset($_POST['upload_evidence'])) {
    $sid = $_POST['student_id'];
    $name = $_POST['full_name'];
    
    if (isset($_FILES['document']) && $_FILES['document']['error'] === 0) {
        $max_size = 10 * 1024 * 1024;
        if ($_FILES['document']['size'] > $max_size) {
            echo "<script>alert('File is too large! Maximum size is 10MB.'); window.location='documents.php';</script>";
            exit();
        }

        $file_data = file_get_contents($_FILES['document']['tmp_name']);
        $file_type = $_FILES['document']['type'];

        $stmt = $conn->prepare("UPDATE student_records SET attachment_path = ?, file_mime = ? WHERE student_id = ? AND full_name = ?");
        $stmt->bind_param("bsss", $file_data, $file_type, $sid, $name);
        $stmt->send_long_data(0, $file_data);

        if (!$stmt->execute()) {
            die("Execute failed: " . $stmt->error);
        }
        $stmt->close();
    }
    header("Location: documents.php"); 
    exit();
}

$total_files = $conn->query("SELECT COUNT(*) as total FROM student_records WHERE attachment_path IS NOT NULL AND attachment_path != ''")->fetch_assoc()['total'];
$ongoing_count = $conn->query("SELECT COUNT(*) as total FROM student_records WHERE case_status='Ongoing'")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Case Management & Evidence | MCST</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .glass { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); }
        [x-cloak] { display: none !important; }
        .status-pulse { animation: pulse 2s infinite; }
        @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.5; } 100% { opacity: 1; } }
    </style>
</head>
<body class="bg-[#f8fafc] text-slate-900" x-data="{ searchQuery: '', showUploadModal: false }">

    <div class="fixed left-0 top-0 h-full w-20 bg-indigo-900 flex flex-col items-center py-8 space-y-8 shadow-2xl z-40 hidden md:flex">
        <div class="w-12 h-12 bg-white rounded-xl flex items-center justify-center font-bold text-indigo-900 shadow-lg italic">MC</div>
        <nav class="flex flex-col space-y-6">
            <a href="index.php" class="p-3 text-indigo-200 hover:bg-indigo-800 rounded-xl transition-all">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            </a>
            <a href="manage.php" class="p-3 text-indigo-200 hover:bg-indigo-800 rounded-xl transition-all"> <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg></a>
            <button class="p-3 text-white bg-indigo-800 rounded-xl transition-all shadow-indigo-500/50 ring-2 ring-indigo-400">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            </button>
            <a href="logout.php" class="p-3 text-red-300 hover:bg-red-900/50 rounded-xl transition-all">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            </a>
        </nav>
    </div>

    <div class="md:ml-20 min-h-screen">
        <header class="bg-white border-b border-slate-200 px-8 py-4 flex justify-between items-center sticky top-0 z-30">
            <div>
                <h1 class="text-xl font-bold text-slate-800">Case Management</h1>
                <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">Ongoing Trackers & Monitoring</p>
            </div>
            <div class="flex items-center space-x-4">
                <button @click="showUploadModal = true" class="bg-indigo-600 text-white px-5 py-2 rounded-2xl text-xs font-bold hover:bg-indigo-700 transition-all shadow-lg shadow-indigo-100 flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Upload Evidence
                </button>
                <div class="relative hidden lg:block">
                    <input type="text" x-model="searchQuery" placeholder="Search students..." class="bg-slate-50 border-0 rounded-2xl py-2 pl-10 pr-4 text-sm focus:ring-2 focus:ring-indigo-500 transition-all outline-none w-48">
                    <svg class="w-4 h-4 absolute left-3 top-2.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                </div>
            </div>
        </header>

        <main class="p-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <div class="bg-indigo-600 p-6 rounded-3xl shadow-xl shadow-indigo-200 text-white relative overflow-hidden">
                    <div class="relative z-10 font-medium text-indigo-100 mb-1">Files in System</div>
                    <div class="relative z-10 text-4xl font-bold"><?php echo $total_files; ?></div>
                    <div class="absolute -right-4 -bottom-4 opacity-10"><svg class="w-32 h-32" fill="currentColor" viewBox="0 0 24 24"><path d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg></div>
                </div>
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200 flex items-center justify-between">
                    <div>
                        <div class="text-slate-400 font-medium mb-1 uppercase text-[10px] tracking-widest">Active Ongoing Cases</div>
                        <div class="text-3xl font-bold text-orange-500"><?php echo $ongoing_count; ?></div>
                    </div>
                    <div class="w-12 h-12 bg-orange-50 rounded-2xl flex items-center justify-center text-orange-500">
                        <svg class="w-6 h-6 status-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                </div>
            </div>

            <h2 class="text-sm font-black text-slate-800 uppercase tracking-widest mb-4 px-2">Ongoing Trackers</h2>
            
            <div class="bg-white rounded-[2rem] border border-slate-200 overflow-hidden shadow-sm">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 border-b border-slate-100 uppercase text-[10px] font-bold text-slate-400 tracking-widest">
                        <tr>
                            <th class="px-8 py-4">Student</th>
                            <th class="px-8 py-4">Case Type</th>
                            <th class="px-8 py-4">Meeting Date</th>
                            <th class="px-8 py-4">Evidence</th>
                            <th class="px-8 py-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php
                        $ongoing = $conn->query("SELECT * FROM student_records WHERE case_status != 'Resolved' ORDER BY meeting_date ASC");
                        if($ongoing->num_rows > 0):
                            while ($row = $ongoing->fetch_assoc()):
                                $mDate = !empty($row['meeting_date']) ? date('M d, Y', strtotime($row['meeting_date'])) : 'Not Scheduled';
                                $isToday = (!empty($row['meeting_date']) && $row['meeting_date'] == date('Y-m-d'));
                                
                                // Logic to prepare the image/file display from BLOB
                                $hasFile = !empty($row['attachment_path']);
                                $fileBase64 = $hasFile ? 'data:' . $row['file_mime'] . ';base64,' . base64_encode($row['attachment_path']) : null;
                        ?>
                        <tr class="hover:bg-slate-50/50 transition-colors" x-show="searchQuery === '' || '<?php echo strtolower($row['full_name']); ?>'.includes(searchQuery.toLowerCase())">
                            <td class="px-8 py-4">
                                <div class="font-bold text-slate-800 text-sm"><?php echo htmlspecialchars($row['full_name']); ?></div>
                                <div class="text-[10px] text-slate-400 font-medium"><?php echo $row['student_id']; ?></div>
                            </td>
                            <td class="px-8 py-4 text-xs font-semibold text-slate-600"><?php echo $row['case_type']; ?></td>
                            <td class="px-8 py-4">
                                <span class="px-3 py-1 rounded-full text-[10px] font-bold <?php echo $isToday ? 'bg-indigo-600 text-white shadow-lg' : 'bg-slate-100 text-slate-600'; ?>">
                                    <?php echo $mDate; ?>
                                </span>
                            </td>
                            <td class="px-8 py-4">
                                <?php if($hasFile): ?>
                                    <a href="<?php echo $fileBase64; ?>" download="Evidence_<?php echo $row['student_id']; ?>" class="flex items-center gap-2 group">
                                        <div class="w-8 h-8 rounded-lg bg-indigo-50 flex items-center justify-center text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white transition-all">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" stroke-width="2"></path><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                        </div>
                                        <span class="text-[10px] font-bold text-indigo-600 uppercase">View File</span>
                                    </a>
                                <?php else: ?>
                                    <span class="text-[10px] font-bold text-slate-300 uppercase italic">No File</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-8 py-4">
                                <span class="flex items-center gap-2 text-[10px] font-bold uppercase <?php echo $row['case_status'] == 'Ongoing' ? 'text-orange-500' : 'text-slate-400'; ?>">
                                    <span class="w-1.5 h-1.5 rounded-full bg-current <?php echo $row['case_status'] == 'Ongoing' ? 'status-pulse' : ''; ?>"></span>
                                    <?php echo $row['case_status']; ?>
                                </span>
                            </td>
                        </tr>
                        <?php 
                            endwhile; 
                        else:
                        ?>
                        <tr>
                            <td colspan="5" class="px-8 py-12 text-center text-slate-400 text-xs font-medium uppercase tracking-widest">No ongoing cases found</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <div x-show="showUploadModal" class="fixed inset-0 z-50 flex items-center justify-center p-4" x-cloak>
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showUploadModal = false"></div>
        <div class="glass w-full max-w-md rounded-[2.5rem] shadow-2xl overflow-hidden relative z-10 border border-white/40">
            <div class="p-8">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-black text-slate-800 tracking-tight">Add New Evidence</h2>
                    <button @click="showUploadModal = false" class="text-slate-400 hover:text-slate-600 italic text-sm font-bold uppercase">Cancel</button>
                </div>
                <form method="POST" enctype="multipart/form-data" class="space-y-4">
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest ml-1">Attach to Student</label>
                        <input type="text" name="student_id" placeholder="Student ID" required class="w-full px-4 py-3 bg-slate-50 rounded-2xl outline-none border border-transparent focus:border-indigo-500 transition-all text-sm">
                        <input type="text" name="full_name" placeholder="Full Name" required class="w-full px-4 py-3 bg-slate-50 rounded-2xl outline-none border border-transparent focus:border-indigo-500 transition-all text-sm">
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest ml-1">Select File</label>
                        <input type="file" name="document" required class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer bg-slate-50 p-3 rounded-2xl border border-dashed border-slate-300">
                    </div>
                    <button type="submit" name="upload_evidence" class="w-full bg-indigo-600 text-white font-bold py-4 rounded-2xl hover:bg-indigo-700 shadow-lg shadow-indigo-100 transition-all mt-4">Confirm Upload</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>