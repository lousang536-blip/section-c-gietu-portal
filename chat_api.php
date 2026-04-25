<?php
include 'db.php';
if (!isset($_SESSION['reg_no'])) exit;
$my_reg = $_SESSION['reg_no'];

// --- 1. AUTO-CLEANUP & DELETE ---
$old_imgs = $conn->query("SELECT msg_id, chat_image FROM chats WHERE chat_image IS NOT NULL AND timestamp < NOW() - INTERVAL 48 HOUR");
while($old_imgs && $r = $old_imgs->fetch_assoc()) {
    @unlink("photos/" . $r['chat_image']);
    $conn->query("UPDATE chats SET chat_image = NULL WHERE msg_id = {$r['msg_id']}");
}

if (isset($_POST['action']) && $_POST['action'] == 'delete_chat') {
    if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) exit;
    $msg_id = intval($_POST['chat_id']);
    $stmt = $conn->prepare("SELECT chat_image FROM chats WHERE msg_id = ? AND sender_reg_no = ?");
    $stmt->bind_param("is", $msg_id, $my_reg); $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    if ($res) {
        if (!empty($res['chat_image'])) { @unlink("photos/" . $res['chat_image']); }
        $conn->query("UPDATE chats SET is_deleted = 1, chat_image = NULL, message = '' WHERE msg_id = $msg_id");
    }
    exit;
}

// --- 2. GALLERY ACTIONS (REPORT/DELETE) ---
if (isset($_POST['action']) && $_POST['action'] == 'report_photo') {
    $id = intval($_POST['content_id']);
    $conn->query("UPDATE memories SET reports = reports + 1 WHERE id = $id");
    exit;
}

if (isset($_POST['action']) && $_POST['action'] == 'delete_content') {
    if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) exit;
    $id = intval($_POST['content_id']);
    $stmt = $conn->prepare("SELECT content, type FROM memories WHERE id = ? AND sender_reg_no = ?");
    $stmt->bind_param("is", $id, $my_reg); $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    if ($res) {
        if ($res['type'] == 'photo') { @unlink("photos/" . $res['content']); }
        $conn->query("DELETE FROM memories WHERE id = $id");
    }
    exit;
}

// --- 3. FETCH PROFILE (FULL DETAILS) ---
if (isset($_GET['action']) && $_GET['action'] == 'fetch_profile') {
    $stmt = $conn->prepare("SELECT name, roll_no, reg_no, father_name, mother_name, phone, dob, email FROM students WHERE reg_no = ?");
    $stmt->bind_param("s", $_GET['user_id']); $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();
    if($p) {
        echo "<div style='padding:12px 15px; display:flex; gap:15px; align-items:center; background:#fff; border-bottom:1px solid #ddd;'>
                <img src='photos/{$p['reg_no']}.jpg' onerror=\"this.src='photos/default.jpg'\" width='70' height='70' style='border-radius:50%; border:3px solid #1a73e8; object-fit:cover;'>
                <div style='flex:1; line-height:1.3;'>
                    <b style='font-size:16px; color:#0d47a1;'>".htmlspecialchars($p['name'])."</b>
                    <div style='display:grid; grid-template-columns: repeat(auto-fit, minmax(110px, 1fr)); gap:4px 10px; margin-top:6px; font-size:10px; color:#555;'>
                        <span><b>Roll:</b> {$p['roll_no']}</span><span><b>Reg:</b> {$p['reg_no']}</span><span><b>DOB:</b> {$p['dob']}</span>
                        <span><b>Phone:</b> {$p['phone']}</span><span><b>Father:</b> {$p['father_name']}</span><span><b>Mother:</b> {$p['mother_name']}</span>
                        <span style='grid-column: 1 / -1; color:#1a73e8;'><b>Email:</b> {$p['email']}</span>
                    </div>
                </div>
              </div>";
    }
    exit;
}

// --- 4. FETCH USERS (WITH UNREAD BADGE) ---
if (isset($_GET['action']) && $_GET['action'] == 'fetch_users') {
    echo "<div onclick='setReceiver(null)' style='padding:15px; cursor:pointer; color:#0d47a1; font-weight:bold; background:#e8f0fe;'>🌍 World Chat</div>";
    $sql = "SELECT s.reg_no, s.name, (SELECT COUNT(*) FROM chats c WHERE c.sender_reg_no = s.reg_no AND c.receiver_reg_no = '$my_reg' AND c.is_read = 0 AND c.is_deleted = 0) as unread_count, CASE WHEN s.last_activity > NOW() - INTERVAL 2 MINUTE THEN 1 ELSE 0 END as is_online FROM students s WHERE s.reg_no != '$my_reg' ORDER BY is_online DESC, unread_count DESC, s.name ASC";
    $res = $conn->query($sql);
    while($s = $res->fetch_assoc()) {
        $color = $s['is_online'] ? '#1a73e8' : '#bdc3c7';
        $badge = ($s['unread_count'] > 0) ? "<span style='background:#1a73e8; color:white; border-radius:50%; padding:2px 7px; font-size:10px; margin-right:8px; font-weight:bold;'>{$s['unread_count']}</span>" : "";
        echo "<div onclick=\"setReceiver('{$s['reg_no']}')\" style='padding:12px 15px; cursor:pointer; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #eee;'>
                <span style='font-size:14px;'>{$s['name']}</span>
                <div style='display:flex; align-items:center;'>$badge<span style='width:10px; height:10px; border-radius:50%; background:$color;'></span></div>
              </div>";
    }
    exit;
}

// --- 5. FETCH CHATS (FIXED: MARKS READ) ---
if (isset($_GET['action']) && $_GET['action'] == 'fetch') {
    $rec_reg = $_GET['receiver_id'] ?? null;
    if ($rec_reg && $rec_reg != 'null') {
        $conn->query("UPDATE chats SET is_read = 1 WHERE sender_reg_no = '$rec_reg' AND receiver_reg_no = '$my_reg'");
        $sql = "SELECT chats.*, students.name FROM chats JOIN students ON chats.sender_reg_no = students.reg_no WHERE (sender_reg_no = '$my_reg' AND receiver_reg_no = '$rec_reg') OR (sender_reg_no = '$rec_reg' AND receiver_reg_no = '$my_reg') ORDER BY timestamp ASC";
    } else {
        $sql = "SELECT chats.*, students.name FROM chats JOIN students ON chats.sender_reg_no = students.reg_no WHERE receiver_reg_no IS NULL ORDER BY timestamp ASC";
    }
    $result = $conn->query($sql);
    while($row = $result->fetch_assoc()) {
        $isMe = ($row['sender_reg_no'] == $my_reg);
        $bg = $isMe ? '#e3f2fd' : '#fff';
        echo "<div style='align-self:".($isMe?'flex-end':'flex-start')."; background:".$bg."; padding:10px 15px; border-radius:10px; margin-bottom:10px; max-width:75%; box-shadow:0 1px 2px rgba(0,0,0,0.1); position:relative;'>";
        if ($row['is_deleted'] == 1) { echo "<i>🚫 Deleted</i>"; } 
        else {
            if(!$isMe && (!$rec_reg || $rec_reg == 'null')) echo "<small style='font-weight:bold; color:#0d47a1; display:block;'>{$row['name']}</small>";
            if (!empty($row['chat_image'])) echo "<img src='photos/{$row['chat_image']}' onclick='openLightbox(this.src)' style='max-width:100%; border-radius:5px; margin-bottom:5px; display:block;'>";
            if (!empty($row['message'])) { $dec = openssl_decrypt($row['message'], "AES-128-ECB", CHAT_SECRET_KEY); echo htmlspecialchars($dec ?: $row['message']); }
            if ($isMe) echo "<span onclick='deleteChat({$row['msg_id']})' style='position:absolute; top:-5px; right:-10px; background:#ff4757; color:white; border-radius:50%; width:18px; height:18px; text-align:center; font-size:12px; cursor:pointer;'>&times;</span>";
        }
        echo "</div>";
    }
    exit;
}

// --- 6. GALLERY & MARQUEE FETCH ---
if (isset($_GET['action']) && $_GET['action'] == 'fetch_gallery') {
    $res = $conn->query("SELECT memories.*, students.name FROM memories JOIN students ON memories.sender_reg_no = students.reg_no WHERE type='photo' AND reports < 3 ORDER BY timestamp DESC");
    while($m = $res->fetch_assoc()) {
        $path = "photos/" . $m['content'];
        echo "<div class='gallery-item' style='position:relative; height:150px; border-radius:8px; overflow:hidden; background:#111;'>
                <img src='$path' onclick='openLightbox(\"$path\")' style='width:100%; height:100%; object-fit:cover;'>
                <button onclick='event.stopPropagation(); reportPhoto({$m['id']})' style='position:absolute; bottom:5px; right:5px; background:rgba(255,0,0,0.7); color:white; border:none; padding:2px 6px; border-radius:3px; font-size:9px;'>🚩 Report</button>";
        if($m['sender_reg_no'] == $my_reg) echo "<button onclick='event.stopPropagation(); deleteContent({$m['id']}, \"photo\")' style='position:absolute; top:5px; right:5px; background:red; color:white; border:none; padding:2px 6px; border-radius:3px; font-size:10px;'>Delete</button>";
        echo "</div>";
    }
    exit;
}

if (isset($_GET['action']) && $_GET['action'] == 'fetch_memories') {
    $res = $conn->query("SELECT memories.*, students.name FROM memories JOIN students ON memories.sender_reg_no = students.reg_no WHERE type='quote' ORDER BY timestamp DESC LIMIT 15");
    if($res->num_rows > 0) {
        while($m = $res->fetch_assoc()) echo "<span style='margin-right:100px;'>&ldquo;".htmlspecialchars($m['content'])."&rdquo; — <b>{$m['name']}</b></span>";
    } else { echo "Welcome to Class Portal! Post your thoughts in settings."; }
    exit;
}

// --- 7. POST MESSAGE ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['csrf_token']) && !isset($_POST['action'])) {
    $msg = trim($_POST['message'] ?? ''); $img_name = null;
    if (isset($_FILES['chat_image']) && $_FILES['chat_image']['error'] === 0) {
        $ext = strtolower(pathinfo($_FILES['chat_image']['name'], PATHINFO_EXTENSION));
        $img_name = "cimg_".time()."_".rand(100,999).".".$ext;
        move_uploaded_file($_FILES['chat_image']['tmp_name'], "photos/".$img_name);
    }
    if ($msg !== "") {
                $bad = ['madarchod','bhenchod','behenchod','magiha','chut','bokachoda','gendu','gandu','lund','magihen','maigihen','ghudagehi','ghudagiha','gehi','chodi','muti','mutthi','hatigiha','fuckup','bitch','fuckyou','gandmara','basturd','motherfucker','jantkabal','jhant','pussy','puit','pueet','babbe','boobs','boob','randi','rendi','randy','rendy','bhusda','bhosda','bhaosdike','bhosdi','bund','kukurgiha','kukurgehi','patimara','pattimara','kukursalla','lulli','banda','band','harami','sala','randua','giha','randuagiha','salla','bia','horny','horney','porn','bbc','sexy','sex','fucker','bdsm','hot','lesbian','gay']; // Add your words
        foreach ($bad as $b) {
            $p = '/\b' . implode('[\s\-_]*', array_map('preg_quote', str_split($b))) . '\b/i';
            $msg = preg_replace_callback($p, function($m){$r=$m[0];$l=strlen($r); return ($l<=2)?str_repeat('*',$l):$r[0].str_repeat('*',$l-2).$r[$l-1];}, $msg);
        }
        $msg = openssl_encrypt($msg, "AES-128-ECB", CHAT_SECRET_KEY);
    }
    $rec = $_POST['receiver_id'] ?? 'null';
    $sql = ($rec == 'null') ? "INSERT INTO chats (sender_reg_no, receiver_reg_no, message, chat_image) VALUES (?, NULL, ?, ?)" : "INSERT INTO chats (sender_reg_no, receiver_reg_no, message, chat_image) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if($rec == 'null') $stmt->bind_param("sss", $my_reg, $msg, $img_name); else $stmt->bind_param("ssss", $my_reg, $rec, $msg, $img_name);
    $stmt->execute();
}
?>