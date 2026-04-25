    </div> <!-- Fim da div.portal-content-area -->

    <footer class="bg-gray-800 text-center p-4 text-sm text-gray-400">
        &copy; <?php echo '2018 - ' . date('Y'); ?> <?php
            $app_name_footer_portal = '| X2X - System ► Portal de Licenças'; // Valor padrão
            if (function_exists('get_config_value') && isset($pdo)) { // $pdo deve estar disponível
                $app_name_footer_portal = get_config_value('nome_aplicacao', 'Seu Portal de Licenças', $pdo);
            }
            echo htmlspecialchars($app_name_footer_portal);
        ?>. Todos os direitos reservados | X2X - System.
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const userMenuButton = document.getElementById('portalUserMenuButton');
            const userMenuDropdown = document.getElementById('portalUserMenuDropdown');
            const mobileMenuButton = document.getElementById('portalMobileMenuButton');
            const mobileMenu = document.getElementById('portalMobileMenu');

            if (userMenuButton && userMenuDropdown) {
                userMenuButton.addEventListener('click', function (event) {
                    event.stopPropagation();
                    userMenuDropdown.classList.toggle('hidden');
                });
            }

            if (mobileMenuButton && mobileMenu) {
                mobileMenuButton.addEventListener('click', function (event) {
                    event.stopPropagation();
                    mobileMenu.classList.toggle('hidden');
                });
            }

            // Fecha os dropdowns se clicar fora
            document.addEventListener('click', function (event) {
                if (userMenuDropdown && !userMenuDropdown.classList.contains('hidden') && !userMenuButton.contains(event.target) && !userMenuDropdown.contains(event.target)) {
                    userMenuDropdown.classList.add('hidden');
                }
                if (mobileMenu && !mobileMenu.classList.contains('hidden') && !mobileMenuButton.contains(event.target) && !mobileMenu.contains(event.target)) {
                    mobileMenu.classList.add('hidden');
                }
            });
        });

        // Simulate blinking for warning and danger elements
        setInterval(() => {
            const blinkElements = document.querySelectorAll('.blink-danger');
            blinkElements.forEach(el => {
                el.style.visibility = el.style.visibility === 'hidden' ? 'visible' : 'hidden';
            });
        }, 500);
		
		// Simulate blinking for warning elements
        setInterval(() => {
            const blinkElements = document.querySelectorAll('.blink-warning');
            blinkElements.forEach(el => {
                el.style.visibility = el.style.visibility === 'hidden' ? 'visible' : 'hidden';
            });
        }, 1000);

		// Simulate blinking for alert elements
        setInterval(() => {
            const blinkElements = document.querySelectorAll('.blink-alert');
            blinkElements.forEach(el => {
                el.style.visibility = el.style.visibility === 'hidden' ? 'visible' : 'hidden';
            });
        }, 1100);        
		
		// Simulate blinking for alert elements
        setInterval(() => {
            const blinkElements = document.querySelectorAll('.blink-power');
            blinkElements.forEach(el => {
                el.style.visibility = el.style.visibility === 'hidden' ? 'visible' : 'hidden';
            });
        }, 1200); 

    </script>
</body>
</html>
