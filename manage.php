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

// Handle Deletion
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM student_records WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: manage.php?msg=Record Deleted");
}

// Handle Update - UPDATED to include meeting_date and case_status
if (isset($_POST['update_record'])) {
    $id = $_POST['record_id'];
    $case = $_POST['case_type'];
    $remarks = $_POST['remarks'];
    $status = $_POST['case_status'];
    $m_date = !empty($_POST['meeting_date']) ? $_POST['meeting_date'] : NULL;

    $stmt = $conn->prepare("UPDATE student_records SET case_type = ?, remarks = ?, case_status = ?, meeting_date = ? WHERE id = ?");
    $stmt->bind_param("ssssi", $case, $remarks, $status, $m_date, $id);
    $stmt->execute();
    header("Location: manage.php?msg=Record Updated Successfully");
}

$search = isset($_GET['search']) ? $_GET['search'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Records | MCST</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        [x-cloak] { display: none !important; }
        .record-row { transition: all 0.3s ease; }
        .status-pulse { animation: pulse 2s infinite; }
        @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.5; } 100% { opacity: 1; } }
    </style>
</head>
<body class="bg-[#f8fafc] text-slate-900" x-data="{ editModal: false, activeRecord: {}, liveSearch: '<?php echo htmlspecialchars($search); ?>' }">

    <div class="fixed left-0 top-0 h-full w-20 bg-indigo-900 flex flex-col items-center py-8 space-y-8 shadow-2xl z-40 hidden md:flex">
        <div class="w-12 h-12 bg-white rounded-xl flex items-center justify-center font-bold text-indigo-900 shadow-lg italic">MC</div>
        <nav class="flex flex-col space-y-6">
            <a href="index.php" class="p-3 text-indigo-200 hover:bg-indigo-800 rounded-xl transition-all">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
            </a>
            <button class="p-3 text-white bg-indigo-800 rounded-xl transition-all">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
            </button>
            <a href="documents.php" class="p-3 text-white bg-indigo-800 rounded-xl transition-all shadow-indigo-500/50 ring-2 ring-indigo-400"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg></a>
            <a href="logout.php" class="p-3 text-red-300 hover:bg-red-900/50 rounded-xl transition-all">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
            </a>
        </nav>
    </div>

    <div class="md:ml-20 min-h-screen">
        <header class="bg-white border-b border-slate-200 px-8 py-4 flex justify-between items-center sticky top-0 z-30">
            <div>
                <h1 class="text-xl font-bold text-slate-800">Archive Management</h1>
                <p class="text-xs text-slate-400 font-medium uppercase tracking-widest">Update or Delete Records</p>
            </div>
            <div class="relative group">
                <input 
                    type="text" 
                    x-model="liveSearch"
                    placeholder="Search name, ID, or section..." 
                    class="bg-slate-50 border-0 rounded-xl py-2 pl-10 pr-10 text-sm focus:ring-2 focus:ring-indigo-500 transition-all outline-none w-64">
                <svg class="w-4 h-4 absolute left-3 top-2.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                <button x-show="liveSearch.length > 0" @click="liveSearch = ''" class="absolute right-3 top-2.5 text-slate-400 hover:text-indigo-600 transition-colors" x-cloak>
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                </button>
            </div>
        </header>

        <main class="p-8">
            <?php if (isset($_GET['msg'])): ?>
                <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 text-emerald-600 rounded-2xl text-sm font-bold flex items-center gap-3">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                    <?php echo $_GET['msg']; ?>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-[2rem] border border-slate-200 shadow-sm overflow-hidden">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-8 py-5 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Student Information</th>
                            <th class="px-8 py-5 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Status & Schedule</th>
                            <th class="px-8 py-5 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php
                        $query = "SELECT * FROM student_records ORDER BY created_at DESC";
                        $result = $conn->query($query);
                        
                        while ($row = $result->fetch_assoc()):
                            $studentName = strtolower(addslashes($row['full_name']));
                            $studentId = strtolower(addslashes($row['student_id']));
                            $section = strtolower(addslashes($row['section']));
                            $mDate = !empty($row['meeting_date']) ? date('M d, Y', strtotime($row['meeting_date'])) : 'Not Set';
                        ?>
                        <tr 
                            class="record-row hover:bg-slate-50/50 transition-colors"
                            x-show="liveSearch === '' || '<?php echo $studentName; ?>'.includes(liveSearch.toLowerCase()) || '<?php echo $studentId; ?>'.includes(liveSearch.toLowerCase()) || '<?php echo $section; ?>'.includes(liveSearch.toLowerCase())"
                        >
                            <td class="px-8 py-5">
                                <div class="font-bold text-slate-800"><?php echo htmlspecialchars($row['full_name']); ?></div>
                                <div class="flex items-center gap-2 mt-1">
                                    <span class="text-xs text-slate-400 font-medium"><?php echo htmlspecialchars($row['student_id']); ?></span>
                                    <span class="w-1 h-1 bg-slate-300 rounded-full"></span>
                                    <span class="text-[11px] text-indigo-500 font-bold uppercase">Year <?php echo htmlspecialchars($row['year']); ?> - <?php echo htmlspecialchars($row['section']); ?></span>
                                </div>
                                <div class="mt-2 text-[10px] text-slate-400 font-bold uppercase tracking-tight">Case: <?php echo $row['case_type']; ?></div>
                            </td>
                            <td class="px-8 py-5">
                                <div class="flex flex-col gap-2">
                                    <span class="flex items-center gap-2 text-[10px] font-bold uppercase <?php echo $row['case_status'] == 'Ongoing' ? 'text-orange-500' : ($row['case_status'] == 'Resolved' ? 'text-emerald-500' : 'text-slate-400'); ?>">
                                        <span class="w-1.5 h-1.5 rounded-full bg-current <?php echo $row['case_status'] == 'Ongoing' ? 'status-pulse' : ''; ?>"></span>
                                        <?php echo $row['case_status'] ?? 'Ongoing'; ?>
                                    </span>
                                    <span class="px-3 py-1 rounded-full text-[10px] font-bold w-fit bg-slate-100 text-slate-600 border border-slate-200">
                                        📅 <?php echo $mDate; ?>
                                    </span>
                                </div>
                            </td>
                            <td class="px-8 py-5 text-right space-x-2">
                                <button 
                                    @click="activeRecord = { 
                                        id: '<?php echo $row['id']; ?>',
                                        name: '<?php echo addslashes($row['full_name']); ?>',
                                        type: '<?php echo $row['case_type']; ?>',
                                        remarks: '<?php echo addslashes($row['remarks']); ?>',
                                        status: '<?php echo $row['case_status'] ?? 'Ongoing'; ?>',
                                        date: '<?php echo $row['meeting_date']; ?>'
                                    }; editModal = true"
                                    class="text-indigo-600 hover:bg-indigo-50 p-2 rounded-lg transition-all inline-block">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                </button>
                                <a href="manage.php?delete=<?php echo $row['id']; ?>" 
                                   onclick="return confirm('Archive this record permanently?')"
                                   class="text-rose-400 hover:bg-rose-50 p-2 rounded-lg transition-all inline-block">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-4v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <div x-show="editModal" class="fixed inset-0 z-50 flex items-center justify-center p-4" x-cloak>
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="editModal = false"></div>
        <div class="bg-white w-full max-w-lg rounded-[2.5rem] shadow-2xl relative z-10 overflow-hidden">
            <div class="bg-slate-50 p-8 border-b border-slate-100 flex justify-between items-center">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Edit Case File</h2>
                    <p class="text-xs text-slate-400 font-medium" x-text="'Updating details for ' + activeRecord.name"></p>
                </div>
                <button @click="editModal = false" class="text-slate-400 hover:text-slate-600 text-2xl">&times;</button>
            </div>
            
            <form action="manage.php" method="POST" class="p-8 space-y-5">
                <input type="hidden" name="record_id" :value="activeRecord.id">
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-2">Classification</label>
                        <select name="case_type" x-model="activeRecord.type" class="w-full px-4 py-3 bg-slate-50 border-0 rounded-2xl focus:ring-2 focus:ring-indigo-500 outline-none transition-all text-sm">
                            <option>Counseling</option>
                            <option>Disciplinary</option>
                            <option>Follow-up</option>
                            <option>Referral</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-2">Case Status</label>
                        <select name="case_status" x-model="activeRecord.status" class="w-full px-4 py-3 bg-slate-50 border-0 rounded-2xl focus:ring-2 focus:ring-indigo-500 outline-none transition-all text-sm">
                            <option value="Ongoing">Ongoing</option>
                            <option value="Pending">Pending</option>
                            <option value="Resolved">Resolved</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-2">Schedule Meeting Date</label>
                    <input type="date" name="meeting_date" x-model="activeRecord.date" class="w-full px-4 py-3 bg-slate-50 border-0 rounded-2xl focus:ring-2 focus:ring-indigo-500 outline-none transition-all text-sm">
                </div>

                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-2">Case Remarks</label>
                    <textarea name="remarks" rows="3" x-model="activeRecord.remarks" class="w-full px-4 py-3 bg-slate-50 border-0 rounded-2xl focus:ring-2 focus:ring-indigo-500 outline-none transition-all text-sm"></textarea>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" @click="editModal = false" class="flex-1 bg-slate-100 text-slate-600 font-bold py-4 rounded-2xl hover:bg-slate-200 transition">Cancel</button>
                    <button type="submit" name="update_record" class="flex-1 bg-indigo-600 text-white font-bold py-4 rounded-2xl hover:bg-indigo-700 shadow-lg shadow-indigo-100 transition">Update Record</button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>