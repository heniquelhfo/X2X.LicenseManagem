// Helper para requisições AJAX: incluir token CSRF (use em FormData ou headers X-CSRF-Token)
window.getCsrfToken = function () {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
};

document.addEventListener('DOMContentLoaded', function () {
    // --- JavaScript para Sidebar e User Dropdown (Layout Atual) ---
    const sidebar = document.getElementById('adminSidebar'); // Assumindo que o ID da sidebar principal é 'adminSidebar' ou 'sidebar'
    const mainSidebar = document.getElementById('sidebar'); // ID usado no seu HTML para a sidebar principal
    const mobileMenuButton = document.getElementById('mobileMenuButton'); // Para o menu mobile, se aplicável
    const headerMenuButton = document.getElementById('headerMenuButton'); // Botão de menu no header para mobile
    // const sidebarOverlay = document.getElementById('sidebarOverlay'); // Parece não ser mais usado com a sidebar atual
    const userMenuButton = document.getElementById('userMenuButton'); // No seu header, o ID é 'userDropdownButton'

    const notificationDropdownButton = document.getElementById('notificationDropdownButton');
    const notificationDropdownContent = document.getElementById('notificationDropdownContent');

    const userDropdownButton = document.getElementById('userDropdownButton');
    const userMenuDropdown = document.getElementById('userMenuDropdown'); // No seu header, o ID é 'userDropdownContent'
    const userDropdownContent = document.getElementById('userDropdownContent');

    const contentArea = document.getElementById('mainContentArea'); // Ou 'content' se for o ID da área de conteúdo principal
    const toggleSidebarButton = document.getElementById('toggleSidebar');
    // Lógica para o botão de menu no header (mobile)
    // if (headerMenuButton && mainSidebar) {
    //     headerMenuButton.addEventListener('click', function () {
    //         mainSidebar.classList.toggle('collapsed'); // Ou a classe que esconde/mostra no mobile
    //         // Se você tiver um overlay para mobile, controle-o aqui
    //     });
    // }

    // // Lógica para o botão de toggle da sidebar (desktop)
    // if (toggleSidebarButton && mainSidebar && contentArea) {
    //     toggleSidebarButton.addEventListener('click', function() {
    //         mainSidebar.classList.toggle('collapsed');
    //         // Se a área de conteúdo principal precisa de uma classe para expandir/contrair, adicione aqui.
    //         // Ex: contentArea.classList.toggle('expanded');
    //         // No seu CSS, você tem .content.expanded { margin-left: 70px; }
    //         // e #mainContentArea é o ID do seu conteúdo.
    //         // A sidebar tem ID 'sidebar', e o botão 'toggleSidebar'
    //         // O content tem ID 'content' no seu CSS, mas no HTML é 'mainContentArea'
    //         // Vamos assumir que 'mainContentArea' é o que deve ser ajustado ou que você tem um wrapper 'content'
    //         const actualContentWrapper = document.getElementById('content') || contentArea;
    //         if (actualContentWrapper) {
    //             actualContentWrapper.classList.toggle('expanded');
    //         }
    //     });
    // }

// Verifica se os elementos existam antes de adicionar listeners
if (!toggleSidebarButton || !mainSidebar || !contentArea) {
    console.error('Elementos necessários não encontrados no DOM');
}

// Lógica para o botão de menu no header (mobile)
if (headerMenuButton && mainSidebar) {
    headerMenuButton.addEventListener('click', function() {
        mainSidebar.classList.toggle('collapsed');
        // Adiciona/remove classe para overlay se necessário
        document.body.classList.toggle('sidebar-open');
    });
}

// Lógica para o botão de toggle da sidebar (desktop)
if (toggleSidebarButton && mainSidebar && contentArea) {
    toggleSidebarButton.addEventListener('click', function() {
        const isCollapsed = mainSidebar.classList.toggle('collapsed');
        
        // Atualiza o conteúdo principal
        contentArea.classList.toggle('expanded');
        
        // Opcional: Armazena o estado no localStorage para persistência
        localStorage.setItem('sidebarCollapsed', isCollapsed);
        
        // Opcional: Altera ícone/texto do botão conforme estado
        toggleSidebarButton.setAttribute('aria-expanded', !isCollapsed);
    });
}

// Opcional: Carrega estado salvo ao iniciar
document.addEventListener('DOMContentLoaded', function() {
    const savedState = localStorage.getItem('sidebarCollapsed');
    if (savedState === 'true') {
        mainSidebar.classList.add('collapsed');
        contentArea.classList.add('expanded');
        if (toggleSidebarButton) {
            toggleSidebarButton.setAttribute('aria-expanded', 'false');
        }
    }
});



    // Dropdown do Usuário
    if (userDropdownButton && userDropdownContent) {
        userDropdownButton.addEventListener('click', function (event) {
            userDropdownContent.classList.toggle('hidden');
            event.stopPropagation();
        });

        document.addEventListener('click', function (event) {
            if (userDropdownContent && !userDropdownContent.classList.contains('hidden')) {
                if (!userDropdownButton.contains(event.target) && !userDropdownContent.contains(event.target)) {
                    userDropdownContent.classList.add('hidden');
                }
            }
        });
    }


    // Dropdown de Notificações
    if (notificationDropdownButton && notificationDropdownContent) {
        notificationDropdownButton.addEventListener('click', function (event) {
            notificationDropdownContent.classList.toggle('hidden');
            // Opcional: Marcar notificações como vistas/lidas aqui via AJAX se necessário
            event.stopPropagation();
        });

        document.addEventListener('click', function (event) {
            if (notificationDropdownContent && !notificationDropdownContent.classList.contains('hidden')) {
                if (!notificationDropdownButton.contains(event.target) && !notificationDropdownContent.contains(event.target)) {
                    notificationDropdownContent.classList.add('hidden');
                }
            }
        });
    }


    // Efeitos de Blink
    setInterval(() => {
        const blinkDangerElements = document.querySelectorAll('.blink-danger');
        blinkDangerElements.forEach(el => {
            el.style.visibility = el.style.visibility === 'hidden' ? 'visible' : 'hidden';
        });
        const blinkWarningElements = document.querySelectorAll('.blink-warning');
        blinkWarningElements.forEach(el => {
            el.style.visibility = el.style.visibility === 'hidden' ? 'visible' : 'hidden';
        });
    }, 700); // Ajustei o intervalo para um valor único para ambos, pode ser diferente se preferir


    // Funcionalidade de Abas (Tabs)
    const tabs = document.querySelectorAll('.border-b button'); // Seletor genérico, pode precisar ser mais específico
    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            // Primeiro, remove a classe ativa de todas as abas irmãs no mesmo container
            const tabContainer = tab.closest('.border-b');
            if (tabContainer) {
                tabContainer.querySelectorAll('button').forEach(t => t.classList.remove('tab-active'));
            }
            // Adiciona a classe ativa à aba clicada
            tab.classList.add('tab-active');

            // Lógica para mostrar/esconder conteúdo da aba (se aplicável)
            // Exemplo:
            // const targetContentId = tab.dataset.target; // Supondo <button data-target="content-id">
            // document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            // if (targetContentId) document.getElementById(targetContentId)?.classList.add('active');
        });
    });

    // Efeito Hover em License Cards
    const licenseCards = document.querySelectorAll('.license-card');
    licenseCards.forEach(card => {
        card.addEventListener('mouseenter', () => {
            card.classList.add('shadow-lg'); // Ou a classe de hover definida no seu CSS
        });
        card.addEventListener('mouseleave', () => {
            card.classList.remove('shadow-lg');
        });
    });
});
