// Aurelle theme scripts — the design's behaviour (its React runtime) rewritten for the shop's
// real pages: no framework, no inline handlers (the store's Content-Security-Policy blocks
// them). Alpine is never imported here.
import { $, toast, B } from './core.js';
import './chrome.js';
import './bag.js';
import { initFx } from './fx.js';
import './sliders.js';
import './pages.js';
import './product.js';
import './checkout.js';

initFx();

// A message the server left for this page (added to bag, saved, signed in …).
if (B().dataset.toast) toast(B().dataset.toast);
if (B().dataset.toastError) toast(B().dataset.toastError);
