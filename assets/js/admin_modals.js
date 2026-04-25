document.addEventListener('DOMContentLoaded', function () {
    // Função auxiliar genérica para abrir modal
    function openModal(modalElement, modalOverlayElement, titleElement, formElement, acaoInputElement, idInputElement, submitButtonElement, mode, config) {
        if (!modalElement || !modalOverlayElement || !formElement || !titleElement || !acaoInputElement || !submitButtonElement) {
            console.error('Elementos base do modal não encontrados para:', config.name);
            return;
        }

        if (mode === 'add') {
            formElement.reset();
            titleElement.textContent = config.titleAdd;
            acaoInputElement.value = 'adicionar';
            if (idInputElement) idInputElement.value = '';
            submitButtonElement.innerHTML = config.buttonAddHTML;
            if (config.onOpenAdd) config.onOpenAdd();
        } else { // 'edit'
            titleElement.textContent = config.titleEdit;
            acaoInputElement.value = 'editar';
            submitButtonElement.innerHTML = config.buttonEditHTML;
            if (config.onOpenEdit) config.onOpenEdit();
        }

        modalOverlayElement.classList.remove('hidden');
        modalOverlayElement.style.opacity = '1';
        modalElement.classList.remove('hidden');
        requestAnimationFrame(() => { // Garante que a transição CSS ocorra
            modalElement.classList.add('open');
        });
    }

    // Função auxiliar genérica para fechar modal
    function closeModal(modalElement, modalOverlayElement, pageName) {
        if (!modalElement || !modalOverlayElement) { return; }
        modalElement.classList.remove('open');
        modalOverlayElement.style.opacity = '0';
        setTimeout(() => {
            modalElement.classList.add('hidden');
            modalOverlayElement.classList.add('hidden');
            // Limpar parâmetros GET 'acao=editar' após fechar o modal de edição
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('acao') && urlParams.get('acao') === 'editar') {
                const currentPath = window.location.pathname.substring(window.location.pathname.lastIndexOf('/') + 1);
                if (currentPath === pageName) {
                    window.location.href = pageName; // Redireciona para limpar params GET
                }
            }
        }, 300); // Tempo da transição CSS
    }

    // --- Configuração e Lógica para Modal de Produtos ---
    const productModal = document.getElementById('productModal');
    const productModalOverlay = document.getElementById('productModalOverlay');
    const productConfig = {
        name: 'Produto',
        modal: productModal,
        overlay: productModalOverlay,
        title: document.getElementById('productModalTitle'),
        form: document.getElementById('productForm'),
        acaoInput: document.getElementById('formAcaoProduct'),
        idInput: document.getElementById('formIdProduct'),
        submitButton: document.getElementById('submitProductFormButton'),
        closeButton: document.getElementById('closeProductModal'),
        cancelButton: document.getElementById('cancelProductModal'),
        triggerButton: document.getElementById('addProductButton'),
        pageName: 'produtos.php',
        titleAdd: 'Adicionar Novo Produto',
        buttonAddHTML: '<i class="fas fa-plus mr-2"></i> Adicionar Produto',
        titleEdit: 'Editar Produto',
        buttonEditHTML: '<i class="fas fa-save mr-2"></i> Atualizar Produto'
    };

    if (productConfig.triggerButton) productConfig.triggerButton.addEventListener('click', () => openModal(productConfig.modal, productConfig.overlay, productConfig.title, productConfig.form, productConfig.acaoInput, productConfig.idInput, productConfig.submitButton, 'add', productConfig));
    if (productConfig.closeButton) productConfig.closeButton.addEventListener('click', () => closeModal(productConfig.modal, productConfig.overlay, productConfig.pageName));
    if (productConfig.cancelButton) productConfig.cancelButton.addEventListener('click', () => closeModal(productConfig.modal, productConfig.overlay, productConfig.pageName));
    if (productConfig.overlay) productConfig.overlay.addEventListener('click', (event) => { if(event.target === productConfig.overlay) closeModal(productConfig.modal, productConfig.overlay, productConfig.pageName); });
    // Para abrir em modo de edição, a página PHP chamará openModal diretamente (ver abaixo)
    window.openProductModalInEditMode = () => openModal(productConfig.modal, productConfig.overlay, productConfig.title, productConfig.form, productConfig.acaoInput, productConfig.idInput, productConfig.submitButton, 'edit', productConfig);


    // --- Configuração e Lógica para Modal de Licenças ---
    const licenseModal = document.getElementById('licenseModal');
    const licenseModalOverlay = document.getElementById('licenseModalOverlay');
    const codigoLicencaLicModalInputEl = document.getElementById('codigo_licenca_lic_modal');
    const licenseConfig = {
        name: 'Licença',
        modal: licenseModal,
        overlay: licenseModalOverlay,
        title: document.getElementById('licenseModalTitle'),
        form: document.getElementById('licenseForm'),
        acaoInput: document.getElementById('formAcaoLicense'),
        idInput: document.getElementById('formIdLicense'),
        submitButton: document.getElementById('submitLicenseFormButton'),
        closeButton: document.getElementById('closeLicenseModal'),
        cancelButton: document.getElementById('cancelLicenseModal'),
        triggerButton: document.getElementById('addLicenseButton'),
        pageName: 'licencas.php',
        titleAdd: 'Adicionar Nova Licença',
        buttonAddHTML: '<i class="fas fa-plus-circle mr-2"></i> Adicionar Licença',
        titleEdit: 'Editar Licença',
        buttonEditHTML: '<i class="fas fa-save mr-2"></i> Atualizar Licença',
        onOpenAdd: () => {
            if(codigoLicencaLicModalInputEl) {
                codigoLicencaLicModalInputEl.readOnly = false;
                codigoLicencaLicModalInputEl.classList.remove('bg-gray-600', 'cursor-not-allowed', 'text-gray-400'); // Ajuste para seu tema
                codigoLicencaLicModalInputEl.placeholder = '(auto ou manual)';
            }
            if (typeof window.licencasResetGridModulos === 'function') window.licencasResetGridModulos();
            var t0 = Date.now();
            function tryLoadGrid() {
                if (typeof window.licencasCarregarGridModulos === 'function') window.licencasCarregarGridModulos();
                if (Date.now() - t0 < 6000) setTimeout(tryLoadGrid, 350);
            }
            setTimeout(tryLoadGrid, 200);
        },
        onOpenEdit: () => {
            if(codigoLicencaLicModalInputEl) {
                codigoLicencaLicModalInputEl.readOnly = true;
                codigoLicencaLicModalInputEl.classList.add('bg-gray-600', 'cursor-not-allowed', 'text-gray-400'); // Ajuste para seu tema
            }
            if (typeof window.licencasCarregarGridModulos === 'function') {
                setTimeout(function() { window.licencasCarregarGridModulos(); }, 150);
            }
        }
    };

    if (licenseConfig.triggerButton) licenseConfig.triggerButton.addEventListener('click', () => openModal(licenseConfig.modal, licenseConfig.overlay, licenseConfig.title, licenseConfig.form, licenseConfig.acaoInput, licenseConfig.idInput, licenseConfig.submitButton, 'add', licenseConfig));
    if (licenseConfig.closeButton) licenseConfig.closeButton.addEventListener('click', () => closeModal(licenseConfig.modal, licenseConfig.overlay, licenseConfig.pageName));
    if (licenseConfig.cancelButton) licenseConfig.cancelButton.addEventListener('click', () => closeModal(licenseConfig.modal, licenseConfig.overlay, licenseConfig.pageName));
    if (licenseConfig.overlay) licenseConfig.overlay.addEventListener('click', (event) => { if(event.target === licenseConfig.overlay) closeModal(licenseConfig.modal, licenseConfig.overlay, licenseConfig.pageName); });
    window.openLicenseModalInEditMode = () => openModal(licenseConfig.modal, licenseConfig.overlay, licenseConfig.title, licenseConfig.form, licenseConfig.acaoInput, licenseConfig.idInput, licenseConfig.submitButton, 'edit', licenseConfig);


    // --- Configuração e Lógica para Modal de Clientes ---
    const clientModal = document.getElementById('clientModal');
    const clientModalOverlay = document.getElementById('clientModalOverlay');
    const clientConfig = {
        name: 'Cliente',
        modal: clientModal,
        overlay: clientModalOverlay,
        title: document.getElementById('clientModalTitle'),
        form: document.getElementById('clientForm'),
        acaoInput: document.getElementById('formAcaoClient'),
        idInput: document.getElementById('formIdClient'),
        submitButton: document.getElementById('submitClientFormButton'),
        closeButton: document.getElementById('closeClientModal'),
        cancelButton: document.getElementById('cancelClientModal'),
        triggerButton: document.getElementById('addClientButton'),
        pageName: 'clientes.php',
        titleAdd: 'Adicionar Novo Cliente',
        buttonAddHTML: '<i class="fas fa-user-plus mr-2"></i> Adicionar Cliente',
        titleEdit: 'Editar Cliente',
        buttonEditHTML: '<i class="fas fa-save mr-2"></i> Atualizar Cliente'
    };

    if (clientConfig.triggerButton) clientConfig.triggerButton.addEventListener('click', () => openModal(clientConfig.modal, clientConfig.overlay, clientConfig.title, clientConfig.form, clientConfig.acaoInput, clientConfig.idInput, clientConfig.submitButton, 'add', clientConfig));
    if (clientConfig.closeButton) clientConfig.closeButton.addEventListener('click', () => closeModal(clientConfig.modal, clientConfig.overlay, clientConfig.pageName));
    if (clientConfig.cancelButton) clientConfig.cancelButton.addEventListener('click', () => closeModal(clientConfig.modal, clientConfig.overlay, clientConfig.pageName));
    if (clientConfig.overlay) clientConfig.overlay.addEventListener('click', (event) => { if(event.target === clientConfig.overlay) closeModal(clientConfig.modal, clientConfig.overlay, clientConfig.pageName); });
    window.openClientModalInEditMode = () => openModal(clientConfig.modal, clientConfig.overlay, clientConfig.title, clientConfig.form, clientConfig.acaoInput, clientConfig.idInput, clientConfig.submitButton, 'edit', clientConfig);


    // --- Configuração e Lógica para Modal de Empresas ---
    const companyModal = document.getElementById('companyModal');
    const companyModalOverlay = document.getElementById('companyModalOverlay');
    const companyConfig = {
        name: 'Empresa',
        modal: companyModal,
        overlay: companyModalOverlay,
        title: document.getElementById('companyModalTitle'),
        form: document.getElementById('companyForm'),
        acaoInput: document.getElementById('formAcaoCompany'),
        idInput: document.getElementById('formIdCompany'),
        submitButton: document.getElementById('submitCompanyFormButton'),
        closeButton: document.getElementById('closeCompanyModal'),
        cancelButton: document.getElementById('cancelCompanyModal'),
        triggerButton: document.getElementById('addCompanyButton'),
        pageName: 'empresas.php',
        titleAdd: 'Adicionar Nova Empresa',
        buttonAddHTML: '<i class="fas fa-building mr-2"></i> Adicionar Empresa',
        titleEdit: 'Editar Empresa',
        buttonEditHTML: '<i class="fas fa-save mr-2"></i> Atualizar Empresa'
        // onOpenAdd: () => { const cnpjInput = document.getElementById('cnpj_modal'); if(cnpjInput) { /* lógica de máscara CNPJ aqui se necessário */ } }
    };

    if (companyConfig.triggerButton) companyConfig.triggerButton.addEventListener('click', () => openModal(companyConfig.modal, companyConfig.overlay, companyConfig.title, companyConfig.form, companyConfig.acaoInput, companyConfig.idInput, companyConfig.submitButton, 'add', companyConfig));
    if (companyConfig.closeButton) companyConfig.closeButton.addEventListener('click', () => closeModal(companyConfig.modal, companyConfig.overlay, companyConfig.pageName));
    if (companyConfig.cancelButton) companyConfig.cancelButton.addEventListener('click', () => closeModal(companyConfig.modal, companyConfig.overlay, companyConfig.pageName));
    if (companyConfig.overlay) companyConfig.overlay.addEventListener('click', (event) => { if(event.target === companyConfig.overlay) closeModal(companyConfig.modal, companyConfig.overlay, companyConfig.pageName); });
    window.openCompanyModalInEditMode = () => openModal(companyConfig.modal, companyConfig.overlay, companyConfig.title, companyConfig.form, companyConfig.acaoInput, companyConfig.idInput, companyConfig.submitButton, 'edit', companyConfig);

    // Expor as funções de abertura de modal globalmente se as páginas PHP precisarem chamá-las diretamente
    // (por exemplo, para abrir um modal em modo de edição após o carregamento da página)
    // window.openProductModal = (mode = 'add') => openModal(productConfig.modal, ...); // Já feito no seu código original
    // window.openLicenseModal = (mode = 'add') => openModal(licenseConfig.modal, ...);
    // window.openClientModal = (mode = 'add') => openModal(clientConfig.modal, ...);
    // window.openCompanyModal = (mode = 'add') => openModal(companyConfig.modal, ...);
});
