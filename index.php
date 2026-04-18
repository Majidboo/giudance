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

// Handle Form Submission
if (isset($_POST['save_record'])) {
    $sid = $_POST['student_id'];
    $name = $_POST['full_name'];
    $year = $_POST['year']; 
    $section = $_POST['section']; 
    $case = $_POST['case_type'];
    $remarks = $_POST['remarks'];

    $stmt = $conn->prepare("INSERT INTO student_records (student_id, full_name, year, section, case_type, remarks) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $sid, $name, $year, $section, $case, $remarks);
    $stmt->execute();
}

$total_count = $conn->query("SELECT COUNT(*) as total FROM student_records")->fetch_assoc()['total'];
$disc_count = $conn->query("SELECT COUNT(*) as total FROM student_records WHERE case_type='Disciplinary'")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guidance Portal | MCST</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .glass { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-[#f8fafc] text-slate-900" x-data="{ openModal: false, activeStudent: {}, searchQuery: '' }">

    <div class="fixed left-0 top-0 h-full w-20 bg-indigo-900 flex flex-col items-center py-8 space-y-8 shadow-2xl z-40 hidden md:flex">
        <div class="w-12 h-12 bg-white rounded-xl flex items-center justify-center font-bold text-indigo-900 shadow-lg italic">MC</div>
        <nav class="flex flex-col space-y-6">
            <a href="index.php" class="p-3 text-white bg-indigo-800 rounded-xl transition-all shadow-indigo-500/50">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            </a>
            <a href="manage.php" class="p-3 text-indigo-200 hover:bg-indigo-800 rounded-xl transition-all"> <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg></a>
            <a href="documents.php" class="p-3 text-indigo-200 hover:bg-indigo-800 rounded-xl transition-all"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg></a>
            <a href="logout.php" class="p-3 text-red-300 hover:bg-red-900/50 rounded-xl transition-all">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            </a>
        </nav>
    </div>

    <div class="md:ml-20 min-h-screen">
        <header class="bg-white border-b border-slate-200 px-8 py-4 flex justify-between items-center sticky top-0 z-30">
            <div>
                <h1 class="text-xl font-bold text-slate-800">Guidance Management System</h1>
                <p class="text-xs text-slate-400 font-medium uppercase tracking-widest">Office of Student Affairs</p>
            </div>
            <div class="flex items-center space-x-6">
                <div class="relative hidden lg:block">
                    <input type="text" x-model="searchQuery" placeholder="Live Search..." class="bg-slate-50 border-0 rounded-2xl py-2 pl-10 pr-4 text-sm focus:ring-2 focus:ring-indigo-500 transition-all outline-none w-64">
                    <svg class="w-4 h-4 absolute left-3 top-2.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                </div>
                <div class="flex items-center space-x-4 border-l pl-6 border-slate-100">
                    <div class="text-right hidden sm:block">
                        <p class="text-sm font-bold text-slate-700">Administrator</p>
                        <p class="text-[10px] text-green-500 font-bold uppercase">System Online</p>
                    </div>
                    <div class="w-10 h-10 bg-slate-100 rounded-full border-2 border-indigo-100 flex items-center justify-center text-indigo-600 font-bold">A</div>
                </div>
            </div>
        </header>

        <main class="p-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-indigo-600 p-6 rounded-3xl shadow-xl shadow-indigo-200 text-white relative overflow-hidden">
                    <div class="relative z-10 font-medium text-indigo-100 mb-1">Total Case Files</div>
                    <div class="relative z-10 text-4xl font-bold"><?php echo $total_count; ?></div>
                    <div class="absolute -right-4 -bottom-4 opacity-10"><svg class="w-32 h-32" fill="currentColor" viewBox="0 0 20 20"><path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"></path><path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 100 2h.01a1 1 0 100-2H7zm3 0a1 1 0 100 2h3a1 1 0 100-2h-3z" clip-rule="evenodd"></path></svg></div>
                </div>
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200">
                    <div class="text-slate-400 font-medium mb-1">Disciplinary Actions</div>
                    <div class="text-4xl font-bold text-rose-500"><?php echo $disc_count; ?></div>
                </div>
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200">
                    <div class="text-slate-400 font-medium mb-1">Active Counselor</div>
                    <div class="text-lg font-bold text-slate-700">Prof. Libradilla</div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-8">
                <div class="xl:col-span-4">
                    <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden sticky top-24">
                        <div class="bg-slate-50 p-6 border-b border-slate-100">
                            <h2 class="font-bold text-slate-800">Log Student Case</h2>
                        </div>
                        <form method="POST" class="p-6 space-y-5">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="text-xs font-bold text-slate-400 uppercase tracking-tighter ml-1">Student ID</label>
                                    <input type="text" name="student_id" placeholder="2026-001" required class="w-full mt-1 px-4 py-3 bg-slate-50 border-0 rounded-2xl focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-400 uppercase tracking-tighter ml-1">Year Level</label>
                                     <select name="year" class="w-full mt-1 px-4 py-3 bg-slate-50 border-0 rounded-2xl focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                                    <option value="1st Year">1st Year</option>
                                    <option value="2nd Year">2nd Year</option>
                                    <option value="3rd Year">3rd Year</option>
                                    <option value="4th Year">4th Year</option>
                                </select>
                                </div>
                            </div>
                            <div>
                                <label class="text-xs font-bold text-slate-400 uppercase tracking-tighter ml-1">Section</label>
                                <input type="text" name="section" placeholder="BSIT-3A" required class="w-full mt-1 px-4 py-3 bg-slate-50 border-0 rounded-2xl focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div>
                                <label class="text-xs font-bold text-slate-400 uppercase tracking-tighter ml-1">Full Legal Name</label>
                                <input type="text" name="full_name" placeholder="Juan Dela Cruz" required class="w-full mt-1 px-4 py-3 bg-slate-50 border-0 rounded-2xl focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            </div>
                            <div>
                                <label class="text-xs font-bold text-slate-400 uppercase tracking-tighter ml-1">Classification</label>
                                <select name="case_type" class="w-full mt-1 px-4 py-3 bg-slate-50 border-0 rounded-2xl focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                                    <option value="Counseling">Counseling</option>
                                    <option value="Disciplinary">Disciplinary</option>
                                    <option value="Follow-up">Follow-up</option>
                                    <option value="Referral">Referral</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs font-bold text-slate-400 uppercase tracking-tighter ml-1">Session Notes</label>
                                <textarea name="remarks" rows="4" placeholder="Brief summary of the session..." class="w-full mt-1 px-4 py-3 bg-slate-50 border-0 rounded-2xl focus:ring-2 focus:ring-indigo-500 outline-none transition-all"></textarea>
                            </div>
                            <button type="submit" name="save_record" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-4 rounded-2xl shadow-lg shadow-indigo-100 transition-all flex justify-center items-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                                Create Case Entry
                            </button>
                        </form>
                    </div>
                </div>

                <div class="xl:col-span-8">
                    <div class="flex justify-between items-center mb-6 px-2">
                        <h2 class="text-xl font-bold text-slate-800">Case Logs</h2>
                        <span class="text-xs font-bold text-indigo-600 bg-indigo-50 px-3 py-1 rounded-full uppercase">Recent Activity</span>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php
                        $result = $conn->query("SELECT * FROM student_records ORDER BY created_at DESC");
                        while ($row = $result->fetch_assoc()):
                            $studentName = strtolower(addslashes($row['full_name']));
                            $studentID = strtolower(addslashes($row['student_id']));
                            
                            $hasFile = !empty($row['attachment_path']);
                            $fileData = $hasFile ? 'data:' . ($row['file_mime'] ?? 'application/octet-stream') . ';base64,' . base64_encode($row['attachment_path']) : '';
                        ?>
                        <div 
                            class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm hover:shadow-md transition-shadow group"
                            x-show="searchQuery === '' || '<?php echo $studentName; ?>'.includes(searchQuery.toLowerCase()) || '<?php echo $studentID; ?>'.includes(searchQuery.toLowerCase())"
                        >
                            <div class="flex justify-between items-start mb-4">
                                <div class="w-12 h-12 bg-slate-50 rounded-2xl flex items-center justify-center text-indigo-600">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                </div>
                                <div class="flex flex-col items-end gap-2">
                                    <span class="text-[10px] font-bold px-2 py-1 rounded-lg <?php echo $row['case_type'] == 'Disciplinary' ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600'; ?> uppercase">
                                        <?php echo $row['case_type']; ?>
                                    </span>
                                    <?php if($hasFile): ?>
                                        <span class="text-[8px] font-black bg-indigo-600 text-white px-2 py-0.5 rounded-md flex items-center gap-1">
                                            <svg class="w-2 h-2" fill="currentColor" viewBox="0 0 20 20"><path d="M4 3a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V5a2 2 0 00-2-2H4zm12 12H4l4-8 3 6 2-4 3 6z"></path></svg>
                                            FILE ATTACHED
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <h3 class="font-bold text-slate-800 leading-tight"><?php echo htmlspecialchars($row['full_name']); ?></h3>
                            <div class="flex items-center gap-2 mt-1 mb-4">
                                <p class="text-xs text-slate-400"><?php echo htmlspecialchars($row['student_id']); ?></p>
                                <span class="w-1 h-1 bg-slate-300 rounded-full"></span>
                                <p class="text-[10px] text-indigo-500 font-bold uppercase"><?php echo htmlspecialchars($row['year'] ?? 'N/A'); ?> | <?php echo htmlspecialchars($row['section'] ?? 'N/A'); ?></p>
                            </div>
                            
                            <div class="flex justify-between items-center pt-4 border-t border-slate-50">
                                <span class="text-[10px] font-bold text-slate-400 uppercase"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></span>
                                <button 
                                    @click="activeStudent = { 
                                        name: '<?php echo addslashes($row['full_name']); ?>', 
                                        id: '<?php echo $row['student_id']; ?>', 
                                        year: '<?php echo $row['year']; ?>',
                                        section: '<?php echo $row['section']; ?>',
                                        type: '<?php echo $row['case_type']; ?>', 
                                        date: '<?php echo date('F j, Y', strtotime($row['created_at'])); ?>',
                                        remarks: '<?php echo addslashes(preg_replace('/\s+/', ' ', $row['remarks'])); ?>',
                                        file: '<?php echo $fileData; ?>',
                                        hasFile: <?php echo $hasFile ? 'true' : 'false'; ?>
                                    }; openModal = true"
                                    class="text-xs font-bold text-indigo-600 group-hover:underline">
                                    Open Case
                                </button>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <div x-show="openModal" class="fixed inset-0 z-50 flex items-center justify-center p-4" x-cloak>
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="openModal = false"></div>
        <div class="glass w-full max-w-lg rounded-[2.5rem] shadow-2xl overflow-hidden relative z-10 border border-white/50">
            <div class="p-8">
                <div class="flex justify-between items-start mb-8">
                    <div>
                        <p class="text-xs font-bold text-indigo-500 uppercase tracking-widest mb-1">Case Profile</p>
                        <h2 class="text-3xl font-bold text-slate-800" x-text="activeStudent.name"></h2>
                        <p class="text-slate-400 font-medium" x-text="'ID: ' + activeStudent.id + ' • ' + activeStudent.year + ' (' + activeStudent.section + ')'"></p>
                    </div>
                    <button @click="openModal = false" class="bg-slate-100 p-2 rounded-xl text-slate-400 hover:text-slate-600 transition">&times;</button>
                </div>

                <div class="flex gap-4 mb-6">
                    <div class="bg-slate-50 px-4 py-2 rounded-2xl border border-slate-100">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Type</p>
                        <p class="text-sm font-bold text-slate-700" x-text="activeStudent.type"></p>
                    </div>
                    <div class="bg-slate-50 px-4 py-2 rounded-2xl border border-slate-100">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Filed On</p>
                        <p class="text-sm font-bold text-slate-700" x-text="activeStudent.date"></p>
                    </div>
                </div>

                <div x-show="activeStudent.hasFile" class="mb-6">
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-2">Attached Evidence</p>
                    <div class="flex items-center justify-between bg-white p-3 rounded-2xl border border-indigo-100 shadow-sm">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-indigo-50 rounded-xl flex items-center justify-center text-indigo-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                            </div>
                            <span class="text-xs font-bold text-slate-600">Document_Evidence.pdf</span>
                        </div>
                        <a :href="activeStudent.file" download="Evidence_File" class="bg-indigo-600 text-white px-4 py-2 rounded-xl text-xs font-bold hover:bg-indigo-700 transition">Download</a>
                    </div>
                </div>

                <div class="bg-indigo-50/50 p-6 rounded-[2rem] border border-indigo-100">
                    <p class="text-xs font-bold text-indigo-400 uppercase tracking-widest mb-3">Case Remarks</p>
                    <p class="text-slate-700 text-sm leading-relaxed" x-text="activeStudent.remarks"></p>
                </div>
            </div>
            <div class="p-4 bg-slate-50 text-center">
                <button @click="openModal = false" class="w-full bg-slate-800 text-white py-4 rounded-2xl font-bold hover:bg-black transition shadow-lg">Done</button>
            </div>
        </div>
    </div>

</body>
</html>