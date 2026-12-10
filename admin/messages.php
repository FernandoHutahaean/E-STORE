<?php
// admin/messages.php
require_once 'includes/auth.php';
require_once '../config/database.php';

// Flash alerts setup
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

// Handle message deletion
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    $delete_stmt = mysqli_prepare($conn, "DELETE FROM contact_messages WHERE id = ?");
    mysqli_stmt_bind_param($delete_stmt, "i", $id);
    
    if (mysqli_stmt_execute($delete_stmt)) {
        $_SESSION['success'] = "Pesan berhasil dihapus.";
    } else {
        $_SESSION['error'] = "Gagal menghapus pesan dari database.";
    }
    mysqli_stmt_close($delete_stmt);
    header("Location: messages.php");
    exit;
}

// Fetch all contact messages
$query = "SELECT * FROM contact_messages ORDER BY id DESC";
$result = mysqli_query($conn, $query);
$messages = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $messages[] = $row;
    }
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<style>
    .message-subject-text {
        font-weight: 700;
        color: var(--text-dark);
        margin: 0;
        font-size: 13.5px;
    }

    .message-body-preview {
        color: var(--text-muted);
        font-size: 11.5px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 320px;
        display: block;
        margin-top: 2px;
    }

    .action-btn-group {
        display: flex;
        justify-content: center;
        gap: 6px;
    }

    .action-btn-view {
        background-color: #faf5ff;
        color: var(--accent-color) !important;
        border: 1.5px solid rgba(123, 31, 162, 0.2);
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        padding: 5px 12px;
        text-decoration: none !important;
        transition: all 0.3s;
    }

    .action-btn-view:hover {
        background-color: var(--accent-color);
        color: #ffffff !important;
        border-color: var(--accent-color);
    }

    .action-btn-delete {
        background-color: #fff5f5;
        color: var(--danger-color) !important;
        border: 1.5px solid rgba(198, 40, 40, 0.2);
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        padding: 5px 12px;
        text-decoration: none !important;
        transition: all 0.3s;
    }

    .action-btn-delete:hover {
        background-color: var(--danger-color);
        color: #ffffff !important;
        border-color: var(--danger-color);
    }

    /* Modal Styling */
    .msg-modal-info-grid {
        display: grid;
        grid-template-columns: 80px 10px 1fr;
        gap: 10px;
        font-size: 13.5px;
        margin-bottom: 20px;
        border-bottom: 1.5px dashed var(--border-color);
        padding-bottom: 15px;
    }

    .msg-modal-label {
        font-weight: 600;
        color: var(--text-muted);
    }

    .msg-modal-val {
        font-weight: 700;
        color: var(--text-dark);
    }

    .msg-content-body-box {
        background-color: #f8fafc;
        border: 1px solid var(--border-color);
        border-radius: 12px;
        padding: 20px;
        font-size: 14px;
        line-height: 1.6;
        color: var(--text-dark);
        white-space: pre-line;
    }
</style>

<!-- Welcome Section -->
<div style="margin-bottom: 25px;">
    <h2 style="font-size: 24px; font-weight: 800; color: var(--primary-color); margin: 0 0 5px 0;">Pesan Masuk</h2>
    <p style="color: var(--text-muted); margin: 0; font-size:14px; font-weight:500;">Daftar pesan Hubungi Kami dari pelanggan.</p>
</div>

<!-- Alerts -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success" style="border-radius:12px; font-weight:600; margin-bottom:25px;"><i class="fa fa-check-circle"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger" style="border-radius:12px; font-weight:600; margin-bottom:25px;"><i class="fa fa-exclamation-circle"></i> <?php echo $error; ?></div>
<?php endif; ?>

<!-- Messages Table -->
<div class="panel-custom">
    <div class="panel-custom-body" style="padding: 10px 0;">
        <div class="table-responsive-custom">
            <table class="table-custom-db" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 60px; text-align: center;">No</th>
                        <th>Nama Pengirim</th>
                        <th>Email</th>
                        <th>Subjek / Isi Pesan</th>
                        <th>Tanggal Kirim</th>
                        <th style="text-align: center; width: 180px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($messages)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 30px; color: var(--text-muted);">Kotak masuk kosong.</td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $no = 1;
                        foreach ($messages as $msg): 
                            $date_f = date('d M Y H:i', strtotime($msg['created_at']));
                        ?>
                            <tr>
                                <td style="text-align: center; font-weight:700; color:var(--text-muted);"><?php echo $no++; ?></td>
                                <td><strong style="color:var(--text-dark);"><?php echo htmlspecialchars($msg['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($msg['email']); ?></td>
                                <td>
                                    <h5 class="message-subject-text"><?php echo htmlspecialchars($msg['subject']); ?></h5>
                                    <span class="message-body-preview"><?php echo htmlspecialchars($msg['message']); ?></span>
                                </td>
                                <td><?php echo $date_f; ?> WIB</td>
                                <td style="text-align: center;">
                                    <div class="action-btn-group">
                                        <button class="action-btn-view" data-toggle="modal" data-target="#viewMsgModal<?php echo (int)$msg['id']; ?>"><i class="fa fa-search"></i> Detail</button>
                                        <a href="messages.php?delete=<?php echo (int)$msg['id']; ?>" class="action-btn-delete" onclick="return confirm('Apakah Anda yakin ingin menghapus pesan ini?')"><i class="fa fa-trash"></i> Hapus</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php foreach ($messages as $msg): ?>
    <?php $date_f = !empty($msg['created_at']) ? date('d M Y H:i', strtotime($msg['created_at'])) : '-'; ?>
    <!-- View Message Modal -->
    <div class="modal fade" id="viewMsgModal<?php echo (int)$msg['id']; ?>" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content" style="border-radius: 15px; overflow:hidden;">
                <div class="modal-header" style="background-color: #faf5ff; border-bottom: 1.5px solid rgba(123, 31, 162, 0.1);">
                    <button type="button" class="close" data-dismiss="modal" style="font-size:24px;">&times;</button>
                    <h4 class="modal-title" style="font-weight: 800; color: var(--primary-color);"><i class="fa fa-envelope-open" aria-hidden="true"></i> Detail Pesan Masuk</h4>
                </div>
                <div class="modal-body" style="padding: 25px;">
                    <div class="msg-modal-info-grid">
                        <span class="msg-modal-label">Pengirim</span>
                        <span>:</span>
                        <span class="msg-modal-val"><?php echo htmlspecialchars($msg['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>

                        <span class="msg-modal-label">Email</span>
                        <span>:</span>
                        <span class="msg-modal-val"><?php echo htmlspecialchars($msg['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>

                        <?php if(!empty($msg['phone'])): ?>
                            <span class="msg-modal-label">Telepon</span>
                            <span>:</span>
                            <span class="msg-modal-val"><?php echo htmlspecialchars($msg['phone'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php endif; ?>

                        <span class="msg-modal-label">Subjek</span>
                        <span>:</span>
                        <span class="msg-modal-val" style="color:var(--accent-color);"><?php echo htmlspecialchars($msg['subject'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>

                        <span class="msg-modal-label">Tanggal</span>
                        <span>:</span>
                        <span class="msg-modal-val"><?php echo $date_f; ?> WIB</span>
                    </div>

                    <h5 style="font-size:12.5px; font-weight:800; color: var(--text-muted); text-transform:uppercase; margin-bottom:8px; letter-spacing:0.5px;">Isi Pesan:</h5>
                    <div class="msg-content-body-box">
                        <?php echo htmlspecialchars($msg['message'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                </div>
                <div class="modal-footer" style="background-color:#f8fafc; border-top:1px solid var(--border-color);">
                    <button type="button" class="btn btn-default" data-dismiss="modal" style="font-weight:700; border-radius:8px;">Tutup</button>
                    <a href="mailto:<?php echo htmlspecialchars($msg['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>?subject=Re:%20<?php echo rawurlencode($msg['subject'] ?? ''); ?>" class="btn btn-gradient-primary" style="font-weight:700; border-radius:8px; display:inline-flex; align-items:center; gap:8px;">
                        <i class="fa fa-reply" aria-hidden="true"></i> Balas Via Email
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php require_once 'includes/footer.php'; ?>
