<?php
// Ative erros para depuração temporariamente (remova em produção)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Carregue a biblioteca SendGrid
// Se usou Composer:
require 'vendor/autoload.php';
// Se manual: require 'sendgrid/sendgrid-php.php'; // ajuste o caminho

// Verifica se o formulário foi enviado via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Captura e sanitiza os dados
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING);
    $plano = filter_input(INPUT_POST, 'plano', FILTER_SANITIZE_STRING);
    $message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_STRING);

    // Validação básica
    $errors = [];
    if (empty($name)) $errors[] = 'Nome é obrigatório.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'E-mail inválido.';
    if (empty($message)) $errors[] = 'Mensagem é obrigatória.';

    if (!empty($errors)) {
        echo '<p>Erros no formulário:</p><ul>';
        foreach ($errors as $error) echo '<li>' . htmlspecialchars($error) . '</li>';
        echo '</ul>';
        echo '<p><a href="../index.html">Voltar</a></p>';
        exit;
    }

    // Previne injeção
    $name = str_replace(array("\r", "\n"), '', $name);
    $email = str_replace(array("\r", "\n"), '', $email);

    // Corpo do e-mail em HTML
    $body = "
    <html>
        <p><b>Nome: </b>" . htmlspecialchars($name) . "</p>
        <p><b>E-mail: </b>" . htmlspecialchars($email) . "</p>
        <p><b>Telefone: </b>" . htmlspecialchars($phone) . "</p>
        <p><b>Plano: </b>" . htmlspecialchars($plano) . "</p>
        <p><b>Mensagem: </b>" . htmlspecialchars($message) . "</p>
    </html>
    ";

    // Configura o e-mail com SendGrid
    $sg_email = new \SendGrid\Mail\Mail();
    $sg_email->setFrom($email, $name);  // Remetente do usuário (ou use um fixo verificado no SendGrid)
    $sg_email->setSubject('Contato pelo Site');
    $sg_email->addTo('campanhas@agenciaots.com.br');  // Seu e-mail destinatário
    $sg_email->addContent("text/html", $body);

    $sendgrid = new \SendGrid(getenv('SENDGRID_API_KEY'));  // Ou hardcode 'SG.sua_key' para teste

    try {
        $response = $sendgrid->send($sg_email);
        if ($response->statusCode() >= 200 && $response->statusCode() < 300) {
            header('Location: ../index.html?success=1');
            exit;
        } else {
            echo "Erro no envio: Código " . $response->statusCode() . "<br>";
            echo $response->body();
        }
    } catch (Exception $e) {
        echo "Erro ao enviar: " . $e->getMessage();
        echo '<p><a href="../index.html">Voltar</a></p>';
    }
} else {
    header('Location: ../index.html');
    exit;
}
?>