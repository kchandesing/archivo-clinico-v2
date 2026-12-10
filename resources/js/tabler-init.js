/*
Import the Tabler Js with Demo theme
*/
import '../../node_modules/@tabler/core/dist/js/tabler';
import '../../node_modules/@tabler/core/dist/js/tabler-theme.js';
import * as bootstrap from 'bootstrap';
window.bootstrap = window.tabler?.bootstrap || bootstrap;
