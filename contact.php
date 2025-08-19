<?php
// セッションを開始
session_start();

// 設定
$admin_email = 'kobori0209@gmail.com';
$useToken = 1; // CSRFトークン使用設定
$confirmDsp = 1; // 確認画面表示設定

// 初期化
$success_message = '';
$error_messages = [];
$inquiry_id = '';
$empty_flag = 0;
$sendmail = isset($_POST['sendmail']) ? 1 : 0;

// フォーム送信処理の判定
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // フォームデータの取得
  $name = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $phone = trim($_POST['phone'] ?? '');
  $inquiry_type = $_POST['inquiry-type'] ?? '';
  $subject = trim($_POST['subject'] ?? '');
  $message = trim($_POST['message'] ?? '');

  // 必須項目の空チェック
  if (empty($name) || empty($email) || empty($inquiry_type) || empty($subject) || empty($message)) {
    $empty_flag = 1;
  }

  // バリデーション
  if (empty($name)) {
    $error_messages[] = 'お名前は必須です。';
  }

  if (empty($email)) {
    $error_messages[] = 'メールアドレスは必須です。';
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error_messages[] = '有効なメールアドレスを入力してください。';
  }

  if (empty($inquiry_type)) {
    $error_messages[] = 'お問い合わせ種別を選択してください。';
  }

  if (empty($subject)) {
    $error_messages[] = '件名は必須です。';
  }

  if (empty($message)) {
    $error_messages[] = 'お問い合わせ内容は必須です。';
  }

  // 確認画面表示またはメール送信処理
  if (($confirmDsp == 0 || $sendmail == 1) && $empty_flag != 1) {

    // トークンチェック（CSRF対策）※確認画面がONの場合のみ実施
    if ($useToken == 1 && $confirmDsp == 1) {
      if ($sendmail == 1) {
        $token = $_POST['token'] ?? '';
        if (empty($token) || !hash_equals($_SESSION['token'] ?? '', $token)) {
          $error_messages[] = 'セキュリティエラーが発生しました。もう一度お試しください。';
        } else {
          // トークンを削除（再利用防止）
          unset($_SESSION['token']);
        }
      }
    }

    // エラーがない場合の処理
    if (empty($error_messages)) {
      // お問い合わせ番号を生成
      $inquiry_id = date('YmdHis') . rand(100, 999);

      // 問い合わせ種別の日本語変換
      $inquiry_types = [
        'admission' => '入学相談',
        'aviation' => '航空業界就職相談',
        'metaverse' => 'メタバース・DX教育',
        'international' => '留学生サポート',
        'corporate' => '企業研修',
        'other' => 'その他'
      ];
      $inquiry_type_jp = $inquiry_types[$inquiry_type] ?? 'その他';

      try {
        // メール送信
        $mail_sent = sendNotificationEmail($admin_email, [
          $inquiry_id,
          date('Y-m-d H:i:s'),
          $name,
          $email,
          $phone ?: '未記入',
          $inquiry_type_jp,
          $subject,
          $message
        ]);

        $auto_reply_sent = sendAutoReply($email, $name, $inquiry_id);

        $success_message = "お問い合わせを受け付けました。お問い合わせ番号: {$inquiry_id}";

        // 送信成功後、完了ページを表示
        showCompletePage($inquiry_id);
        exit();
      } catch (Exception $e) {
        $error_messages[] = 'システムエラーが発生しました: ' . $e->getMessage();
      }
    }
  }
}

// CSRFトークン生成
if ($useToken == 1 && $confirmDsp == 1 && $empty_flag != 1 && $sendmail != 1 && empty($error_messages)) {
  $_SESSION['token'] = bin2hex(random_bytes(32));
}

// 管理者通知メール送信
function sendNotificationEmail($admin_email, $data) {
  $subject = '【IAI令和義塾】新しいお問い合わせ - ' . $data[6];
  $body = "新しいお問い合わせが届きました。\n\n";
  $body .= "お問い合わせ番号: {$data[0]}\n";
  $body .= "送信日時: {$data[1]}\n";
  $body .= "お名前: {$data[2]}\n";
  $body .= "メールアドレス: {$data[3]}\n";
  $body .= "電話番号: {$data[4]}\n";
  $body .= "お問い合わせ種別: {$data[5]}\n";
  $body .= "件名: {$data[6]}\n";
  $body .= "お問い合わせ内容:\n{$data[7]}\n";

  $headers = "From: noreply@iai-reiwa.com\r\n";
  $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

  return mail($admin_email, $subject, $body, $headers);
}

// 自動返信メール送信
function sendAutoReply($email, $name, $inquiry_id) {
  $subject = '【IAI令和義塾】お問い合わせありがとうございます';
  $body = "{$name} 様\n\n";
  $body .= "この度は、IAI令和義塾へお問い合わせいただき、誠にありがとうございます。\n\n";
  $body .= "お問い合わせ番号: {$inquiry_id}\n";
  $body .= "お問い合わせ日時: " . date('Y年m月d日 H:i') . "\n\n";
  $body .= "内容を確認の上、3営業日以内にご連絡いたします。\n";
  $body .= "お急ぎの場合は、直接 kobori0209@gmail.com までご連絡ください。\n\n";
  $body .= "今後ともよろしくお願いいたします。\n\n";
  $body .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
  $body .= "IAI令和義塾\n";
  $body .= "Email: kobori0209@gmail.com\n";
  $body .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

  $headers = "From: kobori0209@gmail.com\r\n";
  $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

  return mail($email, $subject, $body, $headers);
}

// 完了ページ表示
function showCompletePage($inquiry_id) {
?>
  <!DOCTYPE html>
  <html lang="ja">

  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>送信完了 - IAI令和義塾</title>
    <!-- ファビコン -->
    <link rel="icon" type="image/x-icon" href="img/favicon.ico" />
    <style>
      body {
        font-family: 'Hiragino Sans', 'Yu Gothic UI', sans-serif;
        background: #f8f9fa;
        margin: 0;
        padding: 0;
      }

      .container {
        max-width: 800px;
        margin: 50px auto;
        padding: 0 20px;
      }

      .complete-box {
        background: white;
        padding: 40px;
        border-radius: 10px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        text-align: center;
      }

      .success-icon {
        font-size: 4rem;
        color: #27ae60;
        margin-bottom: 20px;
      }

      .complete-title {
        font-size: 2rem;
        color: #2c3e50;
        margin-bottom: 20px;
      }

      .inquiry-id {
        background: #e8f5e8;
        padding: 15px;
        border-radius: 5px;
        margin: 20px 0;
        font-size: 1.2rem;
        font-weight: bold;
        color: #27ae60;
      }

      .back-link {
        display: inline-block;
        margin-top: 30px;
        padding: 15px 30px;
        background: #3498db;
        color: white;
        text-decoration: none;
        border-radius: 25px;
        transition: all 0.3s ease;
      }

      .back-link:hover {
        background: #2980b9;
        transform: translateY(-2px);
      }
    </style>
  </head>

  <body>
    <div class="container">
      <div class="complete-box">
        <div class="success-icon">✅</div>
        <h1 class="complete-title">送信完了</h1>
        <p>お問い合わせありがとうございます。<br>内容を確認の上、3営業日以内にご連絡いたします。</p>
        <div class="inquiry-id">お問い合わせ番号: <?php echo htmlspecialchars($inquiry_id); ?></div>
        <p>自動返信メールをお送りしましたので、ご確認ください。</p>
        <a href="/" class="back-link">トップページに戻る</a>
      </div>
    </div>
  </body>

  </html>
<?php
}

// 問い合わせ種別の日本語変換関数
function getInquiryTypeJP($type) {
  $inquiry_types = [
    'admission' => '入学相談',
    'aviation' => '航空業界就職相談',
    'metaverse' => 'メタバース・DX教育',
    'international' => '留学生サポート',
    'corporate' => '企業研修',
    'other' => 'その他'
  ];
  return $inquiry_types[$type] ?? 'その他';
}
?>
<!DOCTYPE html>
<html lang="ja">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo ($confirmDsp == 1 && $empty_flag != 1 && $sendmail != 1 && empty($error_messages)) ? '入力確認' : 'お問い合わせ'; ?> - IAI令和義塾</title>
  <!-- ファビコン -->
  <link rel="stylesheet" href="css/style.css" />
  <link rel="icon" type="image/x-icon" href="img/favicon.ico" />
  <script type="text/javascript" src="js/main.js"></script>
  <script type="text/javascript" src="js/top.js"></script>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Hiragino Sans', 'Yu Gothic UI', sans-serif;
      line-height: 1.6;
      color: #333;
      background-color: #f8f9fa;
    }

    .header {
      background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
      color: white;
      padding: 1rem 0;
      position: sticky;
      top: 0;
      z-index: 100;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .header_inner {
      display: flex;
      justify-content: space-between;
      align-items: center;
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 2rem;
    }

    .logo img {
      width: 60px;
      height: 60px;
    }

    .nav_list {
      display: flex;
      list-style: none;
      gap: 2rem;
    }

    .nav_item a {
      color: white;
      text-decoration: none;
      font-weight: 500;
      transition: all 0.3s ease;
      padding: 0.5rem 1rem;
    }

    .nav_item a:hover {
      background-color: rgba(255, 255, 255, 0.2);
      transform: translateY(-2px);
    }

    .container {
      max-width: 1000px;
      margin: 0 auto;
      padding: 0 2rem;
    }

    .breadcrumb {
      background: white;
      padding: 1rem 0;
      border-bottom: 1px solid #eee;
    }

    .breadcrumb ul {
      display: flex;
      list-style: none;
      gap: 0.5rem;
    }

    .breadcrumb a {
      color: #3498db;
      text-decoration: none;
    }

    .page-title {
      text-align: center;
      padding: 3rem 0;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      margin-bottom: 2rem;
    }

    .page-title h1 {
      font-size: 2.5rem;
      margin-bottom: 0.5rem;
      text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
    }

    .section {
      background: white;
      margin: 2rem 0;
      padding: 2rem 1rem;
      border-radius: 10px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    }

    .section h2 {
      font-size: 1.8rem;
      margin-bottom: 1.5rem;
      color: #2c3e50;
      border-bottom: 3px solid #3498db;
      padding-bottom: 0.5rem;
    }

    .form-group {
      margin-bottom: 1.5rem;
    }

    .form-group label {
      display: block;
      margin-bottom: 0.5rem;
      font-weight: bold;
      color: #2c3e50;
    }

    .required {
      color: #e74c3c;
      font-weight: bold;
    }

    input,
    select,
    textarea {
      width: 100%;
      padding: 0.8rem;
      border: 2px solid #ddd;
      border-radius: 5px;
      font-size: 1rem;
      transition: border-color 0.3s ease;
    }

    input:focus,
    select:focus,
    textarea:focus {
      outline: none;
      border-color: #3498db;
      box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
    }

    textarea {
      min-height: 120px;
      resize: vertical;
    }

    .submit-btn {
      background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
      color: white;
      padding: 1rem 2rem;
      border: none;
      border-radius: 18px;
      font-size: 1.1rem;
      font-weight: bold;
      cursor: pointer;
      transition: all 0.3s ease;
      display: block;
      white-space: nowrap;
      margin: 2rem auto 0;
      box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
    }

    .submit-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 25px rgba(52, 152, 219, 0.4);
    }

    .back-btn {
      background: #95a5a6;
      color: white;
      padding: 1rem 3rem;
      border: none;
      border-radius: 20px;
      font-size: 1.1rem;
      font-weight: bold;
      cursor: pointer;
      transition: all 0.3s ease;
      display: block;
      white-space: nowrap;
      margin: 2rem auto 0;
      box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
    }

    .back-btn:hover {
      background: #7f8c8d;
      transform: translateY(-2px);
    }

    .confirm-buttons {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1rem;
      justify-content: center;
      margin-top: 2rem;
      margin: 0 auto;
    }

    .success-message {
      background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
      color: white;
      padding: 1.5rem;
      border-radius: 8px;
      margin-bottom: 2rem;
      text-align: center;
      animation: fadeInUp 0.5s ease;
      box-shadow: 0 4px 20px rgba(39, 174, 96, 0.3);
    }

    .error-message {
      background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
      color: white;
      padding: 1.5rem;
      border-radius: 8px;
      margin-bottom: 2rem;
      animation: fadeInUp 0.5s ease;
      box-shadow: 0 4px 20px rgba(231, 76, 60, 0.3);
    }

    .confirm-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 2rem;
    }

    .confirm-table th,
    .confirm-table td {
      padding: 1rem;
      border-bottom: 1px solid #eee;
      text-align: left;
    }

    .confirm-table th {
      background: #f8f9fa;
      font-weight: bold;
      width: 30%;
    }

    .confirm-table td {
      background: white;
    }

    @keyframes fadeInUp {
      from {
        opacity: 0;
        transform: translateY(30px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    @media (max-width: 768px) {
      .nav_list {
        flex-direction: column;
        gap: 1rem;
      }

      .page-title h1 {
        font-size: 2rem;
      }

      .container {
        padding: 0 1rem;
      }

      .confirm-buttons {
        flex-direction: column;
      }

      .confirm-table th,
      .confirm-table td {
        display: block;
        width: 100%;
      }

      .confirm-table th {
        background: #3498db;
        color: white;
        border-bottom: none;
        padding: 0.5rem 1rem;
      }

      .confirm-table td {
        padding: 1rem;
        border-bottom: 2px solid #eee;
      }
    }
  </style>
</head>

<body>
  <header class="header">
    <div class="header_inner">
      <div class="logo">
        <a href="index.html"><img src="img/logo.png" alt="ロゴ" width="90" height="90" /></a>
      </div>

      <nav class="nav">
        <ul class="nav_list">
          <li class="nav_item"><a href="index.html">ホーム</a></li>
          <li class="nav_item"><a href="index.html#about">学校案内</a></li>
         <li class="nav_item"><a href="index.html#courses">事業案内</a></li>
          <li class="nav_item"><a href="index.html#staff">講師紹介</a></li>
          <li class="nav_item"><a href="index.html#news">ニュース</a></li>
          <li class="nav_item"><a href="index.html#access">アクセス</a></li>
          <li class="nav_item"><a href="contact.html">お問い合わせ</a></li>
        </ul>
      </nav>
      <div class="hamburger" id="js-hamburger">
        <span class="hamburger_border hamburger_border_top"></span>
        <span class="hamburger_border hamburger_border_center"></span>
        <span class="hamburger_border hamburger_border_bottom"></span>
      </div>
      <div class="black_bg" id="js-black-bg"></div>
    </div>
  </header>

  <main>
    <div class="breadcrumb">
      <div class="container">
        <ul>
          <li><a href="/">ホーム</a></li>
          <li>></li>
          <li><a href="contact.html">お問い合わせ</a></li>
          <?php if ($confirmDsp == 1 && $empty_flag != 1 && $sendmail != 1 && empty($error_messages)): ?>
            <li>></li>
            <li>入力確認</li>
          <?php endif; ?>
        </ul>
      </div>
    </div>

    <div class="page-title">
      <div class="container">
        <h1><?php echo ($confirmDsp == 1 && $empty_flag != 1 && $sendmail != 1 && empty($error_messages)) ? '入力確認' : 'お問い合わせ'; ?></h1>
        <p><?php echo ($confirmDsp == 1 && $empty_flag != 1 && $sendmail != 1 && empty($error_messages)) ? '入力内容をご確認ください' : 'ご質問・ご相談がございましたら、お気軽にお問い合わせください'; ?></p>
      </div>
    </div>

    <div class="container">
      <?php if (!empty($error_messages)): ?>
        <div class="error-message">
          <strong>⚠️ エラーが発生しました</strong><br>
          <?php foreach ($error_messages as $error): ?>
            • <?php echo htmlspecialchars($error); ?><br>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($confirmDsp == 1 && $empty_flag != 1 && $sendmail != 1 && empty($error_messages)): ?>
        <!-- 確認画面 -->
        <div class="section">
          <h2>入力内容確認</h2>
          <p style="margin-bottom: 2rem; color: #666;">以下の内容でお問い合わせを送信します。内容に間違いがないかご確認ください。</p>

          <table class="confirm-table">
            <tr>
              <th>お名前</th>
              <td><?php echo htmlspecialchars($name); ?></td>
            </tr>
            <tr>
              <th>メールアドレス</th>
              <td><?php echo htmlspecialchars($email); ?></td>
            </tr>
            <tr>
              <th>電話番号</th>
              <td><?php echo htmlspecialchars($phone ?: '未記入'); ?></td>
            </tr>
            <tr>
              <th>お問い合わせ種別</th>
              <td><?php echo htmlspecialchars(getInquiryTypeJP($inquiry_type)); ?></td>
            </tr>
            <tr>
              <th>件名</th>
              <td><?php echo htmlspecialchars($subject); ?></td>
            </tr>
            <tr>
              <th>お問い合わせ内容</th>
              <td style="white-space: pre-wrap;"><?php echo htmlspecialchars($message); ?></td>
            </tr>
          </table>
          <form method="POST" action="">
            <!-- 隠しフィールドで入力データを保持 -->
            <input type="hidden" name="name" value="<?php echo htmlspecialchars($name); ?>">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
            <input type="hidden" name="phone" value="<?php echo htmlspecialchars($phone); ?>">
            <input type="hidden" name="inquiry-type" value="<?php echo htmlspecialchars($inquiry_type); ?>">
            <input type="hidden" name="subject" value="<?php echo htmlspecialchars($subject); ?>">
            <input type="hidden" name="message" value="<?php echo htmlspecialchars($message); ?>">
            <input type="hidden" name="sendmail" value="1">
            <?php if ($useToken == 1): ?>
              <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['token']); ?>">
            <?php endif; ?>
            <div class="confirm-buttons">
              <button type="button" class="back-btn" onclick="history.back()">戻る</button>
              <button type="submit" class="submit-btn">送信する</button>
            </div>
          </form>
        </div>

      <?php else: ?>
        <!-- 入力フォーム -->
        <div class="section">
          <h2>お問い合わせフォーム</h2>

          <form method="POST" action="">
            <div class="form-group">
              <label for="name">お名前<span class="required">*</span></label>
              <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="form-group">
              <label for="email">メールアドレス<span class="required">*</span></label>
              <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="form-group">
              <label for="phone">電話番号</label>
              <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($phone ?? '', ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="form-group">
              <label for="inquiry-type">お問い合わせ種別<span class="required">*</span></label>
              <select id="inquiry-type" name="inquiry-type" required>
                <option value="">選択してください</option>
                <option value="admission" <?php echo (($inquiry_type ?? '') === 'admission') ? 'selected' : ''; ?>>入学相談</option>
                <option value="aviation" <?php echo (($inquiry_type ?? '') === 'aviation') ? 'selected' : ''; ?>>航空業界就職相談</option>
                <option value="metaverse" <?php echo (($inquiry_type ?? '') === 'metaverse') ? 'selected' : ''; ?>>メタバース・DX教育</option>
                <option value="international" <?php echo (($inquiry_type ?? '') === 'international') ? 'selected' : ''; ?>>留学生サポート</option>
                <option value="corporate" <?php echo (($inquiry_type ?? '') === 'corporate') ? 'selected' : ''; ?>>企業研修</option>
                <option value="other" <?php echo (($inquiry_type ?? '') === 'other') ? 'selected' : ''; ?>>その他</option>
              </select>
            </div>

            <div class="form-group">
              <label for="subject">件名<span class="required">*</span></label>
              <input type="text" id="subject" name="subject" value="<?php echo htmlspecialchars($subject ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="form-group">
              <label for="message">お問い合わせ内容<span class="required">*</span></label>
              <textarea id="message" name="message" placeholder="詳細なご質問・ご相談内容をご記入ください" required><?php echo htmlspecialchars($message ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>

            <button type="submit" class="submit-btn">確認画面へ</button>
          </form>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <footer>
    <div class="container">
      <p>&copy; 2025 IAI令和義塾. All rights reserved.</p>
    </div>
  </footer>

  <script>
    // スムーズスクロール
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
      anchor.addEventListener('click', function(e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
          target.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
          });
        }
      });
    });
  </script>
</body>

</html>