<?php

function sendMail($arr){
  global $settings, $mail;

  try {
    $GLOBALS['sendMailLastError'] = null;

    if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
      throw new \RuntimeException('PHPMailer não encontrado.');
    }

    $host = trim((string) ($settings["smtp_server"] ?? ""));
    $username = trim((string) ($settings["smtp_user"] ?? ""));
    $password = (string) ($settings["smtp_pass"] ?? "");
    $password = trim($password);
    $port = (int) ($settings["smtp_port"] ?? 0);
    $fromName = (string) ($settings["site_title"] ?? "Website");

    if ($host === "" || $username === "" || $password === "" || $port <= 0) {
      throw new \RuntimeException('Config SMTP incompleta.');
    }

    $subject = (string) ($arr["subject"] ?? "");
    $body = (string) ($arr["body"] ?? "");
    $to = $arr["mail"] ?? null;

    if ($subject === "" || $body === "" || !$to) {
      throw new \RuntimeException('Parâmetros de email inválidos.');
    }

    $mailer = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mailer->SMTPDebug = 2;
    $mailer->Debugoutput = function ($str, $level) {
      error_log('[SMTP]['.$level.'] '.$str);
    };
    $mailer->isSMTP();
    $mailer->Host = $host;
    $mailer->SMTPAuth = true;
    $mailer->Username = $username;
    $mailer->Password = $password;
    $mailer->Timeout = 15;
    $mailer->SMTPKeepAlive = false;
    $mailer->SMTPAutoTLS = false;

    $protocolRaw = $settings["smtp_protocol"] ?? 0;
    $protocol = is_string($protocolRaw) ? strtolower(trim($protocolRaw)) : $protocolRaw;
    $secure = "";
    if ($protocol === 1 || $protocol === "1" || $protocol === "tls" || $protocol === "starttls") {
      $secure = "tls";
    } elseif ($protocol === 2 || $protocol === "2" || $protocol === "ssl" || $protocol === "smtps") {
      $secure = "ssl";
    } elseif ($port === 465) {
      $secure = "ssl";
    } elseif ($port === 587) {
      $secure = "tls";
    }
    if ($secure !== "") {
      $mailer->SMTPSecure = $secure;
    }
    $mailer->Port = $port;
    $mailer->SMTPOptions = [
      'ssl' => [
        'verify_peer' => false,
        'verify_peer_name' => false,
        'allow_self_signed' => true,
      ]
    ];
    $mailer->CharSet = "utf-8";
    $mailer->Encoding = "base64";
    $mailer->setFrom($username, $fromName);
    $mailer->isHTML(true);
    $mailer->Subject = $subject;
    $mailer->Body = $body;

    if (isset($mail) && $mail instanceof \PHPMailer\PHPMailer\PHPMailer) {
      $mail = $mailer;
    }

    $sendOnce = function (\PHPMailer\PHPMailer\PHPMailer $m) use ($to) {
      if (is_array($to)) {
        foreach ($to as $goMail) {
          $m->clearAddresses();
          $m->addAddress((string) $goMail);
          $m->send();
        }
      } else {
        $m->addAddress((string) $to);
        $m->send();
      }
      return 1;
    };

    try {
      return $sendOnce($mailer);
    } catch (\Throwable $e) {
      $msg = $e->getMessage();
      $isAuthFail = stripos($msg, 'authenticate') !== false || stripos($msg, 'auth') !== false || stripos($msg, 'password') !== false;
      if ($isAuthFail && strpos($username, '@') !== false) {
        $altUser = substr($username, 0, strpos($username, '@'));
        if ($altUser !== '') {
          $mailer->clearAddresses();
          $mailer->Username = $altUser;
          $mailer->setFrom($username, $fromName);
          return $sendOnce($mailer);
        }
      }
      throw $e;
    }

  } catch (\Throwable $e) {
    $GLOBALS['sendMailLastError'] = $e->getMessage();
    error_log('[sendMail] ' . $e->getMessage());
    return 0;
  }

}
