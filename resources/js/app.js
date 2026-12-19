import './bootstrap';
import { createApp } from 'vue';
import CatalogExplorer from './components/CatalogExplorer.vue';
import VisualSearchPanel from './components/VisualSearchPanel.vue';
import NegoModal from './components/NegoModal.vue';
import LiveChatConsole from './components/LiveChatConsole.vue';
import CheckoutConsole from './components/CheckoutConsole.vue';

function readJsonScript(id) {
    const el = document.getElementById(id);
    return el ? JSON.parse(el.textContent || '{}') : {};
}

const catalogMount = document.getElementById('catalog-explorer-app');
if (catalogMount) {
    createApp(CatalogExplorer, {
        initial: readJsonScript('catalog-initial-data'),
        apiUrl: catalogMount.dataset.apiUrl || '/api/catalog/products',
        visualSearchUrl: catalogMount.dataset.visualSearchUrl || '/api/visual-search',
        labels: readJsonScript('catalog-labels-data'),
    }).mount(catalogMount);
}

const homeVisualMount = document.getElementById('home-visual-search-app');
if (homeVisualMount) {
    createApp(VisualSearchPanel, {
        endpoint: homeVisualMount.dataset.visualSearchUrl || '/api/visual-search',
        labels: readJsonScript('home-visual-labels-data'),
    }).mount(homeVisualMount);
}

const negoMount = document.getElementById('nego-modal-app');
if (negoMount) {
    createApp(NegoModal, {
        product: readJsonScript('nego-product-data'),
        endpoint: negoMount.dataset.endpoint || '',
        labels: readJsonScript('nego-labels-data'),
    }).mount(negoMount);
}

const chatMount = document.getElementById('live-chat-app');
if (chatMount) {
    createApp(LiveChatConsole, {
        initial: readJsonScript('chat-initial-data'),
        currentUserId: Number(chatMount.dataset.userId || 0),
        messagesUrl: chatMount.dataset.messagesUrl || '',
        labels: readJsonScript('chat-labels-data'),
    }).mount(chatMount);
}

const checkoutMount = document.getElementById('checkout-console-app');
if (checkoutMount) {
    createApp(CheckoutConsole, {
        initial: readJsonScript('checkout-initial-data'),
        shippingUrl: checkoutMount.dataset.shippingUrl || '/api/shipping/rates',
        voucherUrl: checkoutMount.dataset.voucherUrl || '/api/checkout/preview-voucher',
        addressUrl: checkoutMount.dataset.addressUrl || '/addresses',
        checkoutUrl: checkoutMount.dataset.checkoutUrl || '/checkout',
        labels: readJsonScript('checkout-labels-data'),
    }).mount(checkoutMount);
}
