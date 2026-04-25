<?php
include 'db.php';
if (!isset($_SESSION['reg_no'])) { header("Location: index.php"); exit; }
$reg = $_SESSION['reg_no'];

// Storage Logic
function get_dir_size($directory) {
    $size = 0; if(!is_dir($directory)) return 0;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) { $size += $file->getSize(); }
    return $size;
}
$total_project_size = get_dir_size(__DIR__);
$current_gb = round($total_project_size/1073741824, 2);

// Actions
if (isset($_POST['update_profile']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    $stmt = $conn->prepare("UPDATE students SET name=?, roll_no=?, phone=?, father_name=?, mother_name=?, dob=?, bio=?, thoughts=? WHERE reg_no=?");
    $stmt->bind_param("sssssssss", $_POST['name'], $_POST['roll_no'], $_POST['phone'], $_POST['father_name'], $_POST['mother_name'], $_POST['dob'], $_POST['bio'], $_POST['thoughts'], $reg);
    $stmt->execute();
    header("Location: dashboard.php"); exit();
}

if (isset($_FILES['class_photo'])) {
    $new_name = "mem_" . time() . "_" . $reg . ".jpg";
    move_uploaded_file($_FILES['class_photo']['tmp_name'], "photos/" . $new_name);
    $stmt = $conn->prepare("INSERT INTO memories (sender_reg_no, type, content) VALUES (?, 'photo', ?)");
    $stmt->bind_param("ss", $reg, $new_name); $stmt->execute();
    header("Location: dashboard.php"); exit();
}

if (isset($_POST['upload_quote'])) {
    $content = trim($_POST['quote_content']);
    $stmt = $conn->prepare("INSERT INTO memories (sender_reg_no, type, content) VALUES (?, 'quote', ?)");
    $stmt->bind_param("ss", $reg, $content); $stmt->execute();
    header("Location: dashboard.php"); exit();
}

$user = $conn->query("SELECT * FROM students WHERE reg_no = '$reg'")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>GIETU Portal</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        :root { --primary-blue: #1a73e8; --dark-blue: #0d47a1; --wa-bg: #e5ddd5; }
        body { margin: 0; display: flex; flex-direction: column; height: 100dvh; font-family: 'Segoe UI', sans-serif; background: var(--wa-bg); overflow: hidden; }
        
        .header { height: 70px; background: #fff; display: flex; justify-content: space-between; align-items: center; padding: 0 15px; border-bottom: 2px solid var(--primary-blue); position: relative; z-index: 2000; flex-shrink: 0; order: 1; }
        .header-logo { position: absolute; left: 50%; transform: translateX(-50%); width: 45px; height: 45px; background: linear-gradient(135deg, #ff4757, #ff6b81); color: white; display: flex; align-items: center; justify-content: center; border-radius: 50%; font-size: 24px; border: 2px solid #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.2); pointer-events: none; z-index: 2500;}
        .user-icon { width: 50px; height: 50px; border-radius: 50%; border: 3px solid var(--primary-blue); cursor: pointer; z-index: 3000; object-fit: cover;}
        
        /* --- MARQUEE STYLE FIX --- */
.marquee { 
    height: 35px; 
    background: var(--dark-blue); 
    color: #fff; 
    overflow: hidden; 
    display: flex; 
    align-items: center; 
    order: 2; /* Mobile order */
    flex-shrink: 0;
    width: 100%;
}

.marquee-content { 
    display: inline-block;
    white-space: nowrap; 
    padding-left: 100%; 
    font-size: 13px;
    animation: scrollMarquee 30s linear infinite;
    will-change: transform;
}

/* Ensure keyframes are defined exactly like this */
@keyframes scrollMarquee { 
    0% { transform: translateX(0); } 
    100% { transform: translateX(-100%); } 
}

/* Laptop Layout: Moves bar to bottom */
@media (min-width: 900px) { 
    .marquee { order: 10; background: #222; } 
    .nav { order: 2; } 
    .main-content { order: 3; } 
}
        .nav { height: 45px; background: #f0f2f5; display: flex; gap: 15px; align-items: center; padding: 0 15px; border-bottom: 1px solid #ddd; order: 3; flex-shrink: 0;}
        .main-content { flex: 1; display: flex; overflow: hidden; position: relative; width: 100%; order: 4;}

        @media (min-width: 900px) { .marquee { order: 10; background: #222; } .nav { order: 2; } .main-content { order: 3; } }

        #chatBox { flex: 1; overflow-y: auto; padding: 15px; display: flex; flex-direction: column; background-image: url('https://user-images.githubusercontent.com/15075759/28719144-86dc0f70-73b1-11e7-911d-60d70fcded21.png'); position: relative;}
        .hidden { display: none !important; }

        #goDownBtn { position: absolute; bottom: 100px; right: 20px; background: white; width: 40px; height: 40px; border-radius: 50%; box-shadow: 0 2px 10px rgba(0,0,0,0.2); display: none; align-items: center; justify-content: center; cursor: pointer; border: none; font-size: 20px; color: var(--primary-blue); z-index: 500;}
        
        .chat-input-area { 
            padding: 10px 10px calc(15px + env(safe-area-inset-bottom)); 
            background: #f0f0f0; display: flex; gap: 10px; align-items: center; z-index: 1000; border-top: 1px solid #ddd; flex-shrink: 0;
        }

        .sidebar { width: 300px; background: #fff; display: flex; flex-direction: column; border-left: 1px solid #ddd; z-index: 1500; transition: 0.3s ease; }
        @media (max-width: 899px) { .sidebar { position: absolute; right: -100%; top: 0; bottom: 0; width: 85%; box-shadow: -5px 0 15px rgba(0,0,0,0.1); } .sidebar.active { right: 0; } }

        #settingsModal { position:fixed; right:10px; top:80px; width:90%; max-width:460px; background:#f4f7f6; border-radius:15px; padding:20px; z-index:4000; border-top: 5px solid var(--primary-blue); max-height:85vh; overflow-y:auto; box-shadow:0 10px 40px rgba(0,0,0,0.4); }
        .upload-zone { background:white; padding:15px; border-radius:10px; margin-bottom:15px; border-left: 4px solid var(--primary-blue); }
        .edit-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .edit-grid label { font-size: 11px; font-weight: bold; color: #555; margin-bottom: 3px; }
        .edit-grid input, .edit-grid textarea { padding: 8px; border: 1px solid #ccc; border-radius: 6px; font-size: 13px; outline:none; }
        .btn-action { background: var(--primary-blue); color: white; border: none; padding: 10px; border-radius: 8px; cursor: pointer; font-weight: bold;}
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 10px; padding: 10px; }
        #refreshIndicator { position: fixed; top: -50px; left: 50%; transform: translateX(-50%); background: var(--primary-blue); color: white; padding: 8px 15px; border-radius: 20px; font-size: 12px; z-index: 9999; transition: top 0.2s ease; box-shadow: 0 2px 10px rgba(0,0,0,0.2); pointer-events: none;}
    </style>
</head>
<body>
    <div id="refreshIndicator">Pull down...</div>
    <div class="header">
        <h2 class="header-title" style="color:var(--primary-blue);" onclick="$('#creditsModal').removeClass('hidden')">Class Portal ⓘ</h2>
        <div class="header-logo">&#x0B2E;&#x0B3E;&#x0B01;</div>
        <img src="photos/<?php echo $reg; ?>.jpg" onerror="this.src='photos/default.jpg'" class="user-icon" onclick="$('#settingsModal').toggleClass('hidden')">
    </div>

    <div class="marquee"><div class="marquee-content" id="mList"></div></div>

    <div class="nav">
        <span onclick="toggleG(false)" style="cursor:pointer; font-weight:600; color:var(--primary-blue);">Chat</span>
        <span onclick="toggleG(true)" style="cursor:pointer; font-weight:600; color:var(--primary-blue); margin-left:15px;">Gallery</span>
        <span style="font-size: 11px; color: #666; margin-left:10px;">storage:<?php echo $current_gb; ?>/20.0</span>
        <span onclick="toggleSidebar()" style="margin-left: auto; color:var(--primary-blue); font-weight:600; cursor:pointer;">👥 Members</span>
    </div>

    <div class="main-content">
        <div id="chatSection" style="flex:1; display:flex; flex-direction:column; position: relative;">
            <div id="fullProfileHeader" style="display:none; z-index:10;"></div>
            <div id="chatBox"></div>
            <button id="goDownBtn" onclick="scrollToBottom()">↓</button>
            <div class="chat-input-area">
                <label style="cursor:pointer; font-size:22px;">📎<input type="file" id="chatImg" accept="image/*" style="display:none;" onchange="$('#filePreviewBadge').show()"></label>
                <div id="filePreviewBadge" style="display:none; color:var(--primary-blue); font-size:10px;">Photo Attached</div>
                <input type="text" id="msg" placeholder="Type message..." style="flex:1; border:none; padding:12px; border-radius:25px; outline:none; background:#fff; font-size:16px;">
                <button onclick="send()" style="background:none; border:none; font-size:24px; cursor:pointer;">➡️</button>
            </div>
        </div>
        <div id="galleryView" class="hidden" style="position:fixed; inset:0; background:#000; z-index:3000; overflow-y:auto; padding-top:70px;">
            <div class="grid" id="gGrid"></div>
            <button onclick="toggleG(false)" class="btn-action" style="background:#333; margin:20px auto; display:block; width:100px;">Back</button>
        </div>
        <div class="sidebar" id="sidebar">
            <div style="padding:15px; background: #f0f2f5; font-weight:bold; border-bottom:1px solid #ddd; display:flex; justify-content:space-between;">
                <span>Classmates</span><span onclick="toggleSidebar()" style="cursor:pointer; color:red;">✕</span>
            </div>
            <div id="userList" style="flex:1; overflow-y:auto;"></div>
        </div>
    </div>

    <div id="settingsModal" class="hidden">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
            <h3 style="margin:0; color:var(--primary-blue);">Settings & Uploads</h3>
            <span onclick="$('#settingsModal').addClass('hidden')" style="cursor:pointer; font-size:20px;">&times;</span>
        </div>
        <div class="upload-zone" style="border-left-color: #28a745;"><h4 style="color:#28a745; margin:0 0 10px; font-size:14px;">📷 Gallery Upload</h4>
            <form method="POST" enctype="multipart/form-data" style="display:flex; gap:10px;"><input type="file" name="class_photo" accept="image/*" required><button type="submit" class="btn-action" style="background:#28a745;">Upload</button></form>
        </div>
        <div class="upload-zone" style="border-left-color: var(--primary-blue);"><h4 style="color:var(--primary-blue); margin:0 0 10px; font-size:14px;">🚀 Post Quote</h4>
            <form method="POST" style="display:flex; gap:10px;"><input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>"><input type="text" name="quote_content" placeholder="Type here..." required style="flex:1;"><button name="upload_quote" class="btn-action">Post</button></form>
        </div>
        <div class="upload-zone" style="border-left-color: var(--dark-blue);"><h4 style="color:var(--dark-blue); margin:0 0 10px; font-size:14px;">📝 Profile Info</h4>
            <form method="POST"><input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>"><div class="edit-grid">
            <div><label>Name</label><input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>"></div>
            <div><label>Roll</label><input type="text" name="roll_no" value="<?php echo htmlspecialchars($user['roll_no']); ?>"></div>
            <div><label>Phone</label><input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>"></div>
            <div><label>DOB</label><input type="date" name="dob" value="<?php echo $user['dob']; ?>"></div>
            <div><label>Father</label><input type="text" name="father_name" value="<?php echo htmlspecialchars($user['father_name']); ?>"></div>
            <div><label>Mother</label><input type="text" name="mother_name" value="<?php echo htmlspecialchars($user['mother_name']); ?>"></div>
            <div style="grid-column:span 2;"><label>Bio</label><textarea name="bio" rows="2"><?php echo htmlspecialchars($user['bio']); ?></textarea></div>
            <div style="grid-column:span 2;"><label>Status</label><input type="text" name="thoughts" value="<?php echo htmlspecialchars($user['thoughts']); ?>"></div></div>
            <button name="update_profile" class="btn-action" style="width:100%; margin-top:10px; background:var(--dark-blue);">Save Changes</button></form>
        </div>
        <a href="logout.php" style="color:red; display:block; text-align:center; font-weight:bold; text-decoration:none;">Logout</a>
    </div>

    <div id="creditsModal" class="hidden" onclick="$(this).addClass('hidden')" style="position:fixed; inset:0; background:rgba(0,0,0,0.8); z-index:6000; display:flex; justify-content:center; align-items:center;">
        <div style="background:#fff; padding:30px; border-radius:15px; text-align:center;" onclick="event.stopPropagation()">
            <h3 style="color:var(--dark-blue);">GIET UNIVERSITY</h3><p>Developed By: Bikash Jyotish & Gemini AI</p><button class="btn-action" onclick="$('#creditsModal').addClass('hidden')">Close</button>
        </div>
    </div>

    <div id="lightbox" onclick="$(this).hide()" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.9); z-index:5000; justify-content:center; align-items:center;"><img id="lbImg" style="max-width:95%; max-height:85%;"></div>

    <script>
        const csrf = '<?php echo $_SESSION['csrf_token']; ?>';
        let rec = null; let userHasScrolledUp = false;

        function toggleSidebar() { $('#sidebar').toggleClass('active'); }
        function toggleG(s) { if(s){ $('#galleryView').removeClass('hidden'); loadG(); } else { $('#galleryView').addClass('hidden'); } }
        function loadG() { $.get('chat_api.php?action=fetch_gallery', d => $('#gGrid').html(d)); }
        
        function setReceiver(id) { 
            rec = id; userHasScrolledUp = false;
            if(window.innerWidth < 900) { $('#sidebar').removeClass('active'); }
            if(id) { $.get('chat_api.php?action=fetch_profile', {user_id:id}, d => $('#fullProfileHeader').html(d).show()); } 
            else { $('#fullProfileHeader').hide(); } 
            loadC(true); 
        }

        function loadC(fScroll = false) { 
            $.get('chat_api.php?action=fetch', {receiver_id:rec}, d => { 
                let c = $('#chatBox'); let wasAtBottom = c[0].scrollTop >= (c[0].scrollHeight - c[0].offsetHeight - 100);
                c.html(d); if(fScroll || (wasAtBottom && !userHasScrolledUp)) { scrollToBottom(); }
            }); 
        }

        function scrollToBottom() { $('#chatBox').scrollTop($('#chatBox')[0].scrollHeight); userHasScrolledUp = false; $('#goDownBtn').fadeOut(200); }
        $('#chatBox').on('scroll', function() { let c = $(this)[0]; if (c.scrollTop < (c.scrollHeight - c.offsetHeight - 300)) { userHasScrolledUp = true; $('#goDownBtn').fadeIn(200).css('display', 'flex'); } else { userHasScrolledUp = false; $('#goDownBtn').fadeOut(200); } });

        function send() { 
            let m = $('#msg').val(); let file = document.getElementById('chatImg').files[0];
            if(m=="" && !file) return;
            let fd = new FormData(); fd.append('message', m); fd.append('csrf_token', csrf); if(rec) fd.append('receiver_id', rec); if(file) fd.append('chat_image', file);
            $.ajax({ url: 'chat_api.php', type: 'POST', data: fd, processData: false, contentType: false, success: function() { $('#msg').val(''); $('#chatImg').val(''); $('#filePreviewBadge').hide(); userHasScrolledUp = false; loadC(true); } });
        }

        function deleteChat(id) { if(confirm("Delete message?")) $.post('chat_api.php', {action:'delete_chat', chat_id:id, csrf_token:csrf}, () => loadC(true)); }
        function reportPhoto(id) { if(confirm("Report photo?")) $.post('chat_api.php', {action:'report_photo', content_id:id}, () => { alert("Reported."); loadG(); }); }
        function deleteContent(id, type) { if(confirm("Delete photo?")) $.post('chat_api.php', {action:'delete_content', content_id:id, csrf_token:csrf}, () => loadG()); }
function refreshData() { 
    $.get('chat_api.php?action=fetch_users', d => $('#userList').html(d)); 
    
    // Fetch quotes and reset animation if empty
    $.get('chat_api.php?action=fetch_memories', d => {
        if(d.trim() == "") {
            $('#mList').html("Welcome to the Portal! Share your thoughts in settings.");
        } else {
            $('#mList').html(d);
        }
    }); 
}        function openLightbox(src) { $('#lbImg').attr('src', src); $('#lightbox').css('display','flex'); }

        setInterval(loadC, 3000); setInterval(refreshData, 5000);
        setReceiver(null); refreshData();
        document.addEventListener('contextmenu', e => e.preventDefault());

        let tS = 0; let tE = 0;
        window.addEventListener('touchstart', (e) => { tS = e.touches[0].pageY; }, {passive: true});
        window.addEventListener('touchmove', (e) => {
            tE = e.touches[0].pageY;
            if (window.scrollY === 0 && tE > tS + 10) {
                let d = tE - tS; if (d > 150) d = 150;
                $('#refreshIndicator').css('top', (d - 60) + 'px');
            }
        }, {passive: true});
        window.addEventListener('touchend', () => {
            if (window.scrollY === 0 && tE > tS + 150) { location.reload(); } 
            else { $('#refreshIndicator').css('top', '-50px'); }
        });
        
    </script>
</body>
</html>