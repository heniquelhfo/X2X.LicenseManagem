<?php
echo "URL: 'http://localhost/site/LicenseManager/generate_hash.php'<br>";
echo "Nome de usuário: admin<br>";
echo "Nome de senha: admin123<br>";
echo password_hash('admin123', PASSWORD_DEFAULT);
?>