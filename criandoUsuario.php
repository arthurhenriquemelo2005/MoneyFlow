
<?php
require_once 'database.php';
//Crindo usuário para testes
$nome = 'Arthur';
$email = 'arthur@bjj.com';
$senha = password_hash('123', PASSWORD_DEFAULT);

try {
    $sql = "INSERT INTO users (name, email, password)
            VALUES (?, ?, ?)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$nome, $email, $senha]);

    echo "Usuário criado com sucesso!";
    echo "<br>ID do usuário: " . $pdo->lastInsertId();

} catch (PDOException $e) {
    echo "Erro ao criar usuário: " . $e->getMessage();
}
