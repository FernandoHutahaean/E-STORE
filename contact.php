<?php
// contact.php
require_once 'header.php';

$success = '';
$error = '';

if (isset($_POST['send_message'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error = "Nama, Email, Subjek, dan Pesan wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $name, $email, $phone, $subject, $message);
            $stmt->execute();
            $stmt->close();

            $success = "Pesan Anda berhasil dikirim! Kami akan segera menghubungi Anda kembali.";
            $name = $email = $phone = $subject = $message = "";
        } catch (mysqli_sql_exception $e) {
            $error = "Gagal mengirim pesan. Silakan coba kembali.";
        }
    }
}
?>

<!-- CONTACT AREA -->
<div class="touch-area section-padding" style="padding-top: 60px;">
    <div class="container">
        <div class="row">

            <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="headline">
                    <h2>Hubungi Kami</h2>
                </div>

                <p style="margin-bottom: 30px; color: #666; font-size: 15px; line-height: 1.7;">
                    Hubungi tim kami apabila Anda memiliki pertanyaan, saran, atau keluhan terkait layanan <?php echo $shop_name; ?>.
                    Kami akan merespons pesan Anda secepat mungkin.
                </p>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success" style="border-radius: 6px;">
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" style="border-radius: 6px;">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <div class="stay-left" style="background: #fff; border: 1px solid #eee; border-radius: 8px; padding: 30px; box-shadow: 0 8px 24px rgba(0,0,0,0.04);">
                    <form action="contact.php" method="post">
                        <div class="row">

                            <div class="col-md-6 col-sm-6 col-xs-12">
                                <div class="touch-left" style="margin-bottom: 20px;">
                                    <label style="font-weight: 700; color: #333;">Nama Lengkap <span style="color:red;">*</span></label>
                                    <input 
                                        type="text" 
                                        name="name" 
                                        value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>" 
                                        required 
                                        placeholder="Masukkan nama lengkap"
                                        style="width: 100%; height: 44px; border-radius: 6px; border: 1px solid #ddd; padding: 0 12px; margin-top: 6px;"
                                    >
                                </div>
                            </div>

                            <div class="col-md-6 col-sm-6 col-xs-12">
                                <div class="touch-right" style="margin-bottom: 20px;">
                                    <label style="font-weight: 700; color: #333;">Alamat Email <span style="color:red;">*</span></label>
                                    <input 
                                        type="email" 
                                        name="email" 
                                        value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" 
                                        required 
                                        placeholder="Masukkan alamat email"
                                        style="width: 100%; height: 44px; border-radius: 6px; border: 1px solid #ddd; padding: 0 12px; margin-top: 6px;"
                                    >
                                </div>
                            </div>

                        </div>

                        <div class="row">

                            <div class="col-md-6 col-sm-6 col-xs-12">
                                <div class="touch-left" style="margin-bottom: 20px;">
                                    <label style="font-weight: 700; color: #333;">Nomor Telepon</label>
                                    <input 
                                        type="text" 
                                        name="phone" 
                                        value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>" 
                                        placeholder="Masukkan nomor telepon"
                                        style="width: 100%; height: 44px; border-radius: 6px; border: 1px solid #ddd; padding: 0 12px; margin-top: 6px;"
                                    >
                                </div>
                            </div>

                            <div class="col-md-6 col-sm-6 col-xs-12">
                                <div class="touch-right" style="margin-bottom: 20px;">
                                    <label style="font-weight: 700; color: #333;">Subjek Pesan <span style="color:red;">*</span></label>
                                    <input 
                                        type="text" 
                                        name="subject" 
                                        value="<?php echo isset($subject) ? htmlspecialchars($subject) : ''; ?>" 
                                        required 
                                        placeholder="Masukkan subjek pesan"
                                        style="width: 100%; height: 44px; border-radius: 6px; border: 1px solid #ddd; padding: 0 12px; margin-top: 6px;"
                                    >
                                </div>
                            </div>

                        </div>

                        <div class="row">
                            <div class="col-md-12 col-xs-12">
                                <div class="touch-single" style="margin-bottom: 25px;">
                                    <label style="font-weight: 700; color: #333;">Isi Pesan <span style="color:red;">*</span></label>
                                    <textarea 
                                        name="message" 
                                        required 
                                        placeholder="Tulis pesan Anda di sini"
                                        style="width: 100%; height: 160px; border-radius: 6px; border: 1px solid #ddd; padding: 12px; margin-top: 6px; resize: vertical;"
                                    ><?php echo isset($message) ? htmlspecialchars($message) : ''; ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="form_submit">
                            <button 
                                type="submit" 
                                name="send_message" 
                                class="btn btn-default" 
                                style="background: linear-gradient(135deg, #7b1fa2, #4a148c); color: #fff; border: none; padding: 12px 35px; font-weight: 700; border-radius: 6px;"
                            >
                                KIRIM PESAN
                            </button>
                        </div>
                    </form>
                </div>

            </div>

        </div>
    </div>
</div>
<!-- CONTACT AREA END -->

<?php require_once 'footer.php'; ?>