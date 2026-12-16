import './bootstrap';
import Alpine from 'alpinejs';
import 'bootstrap/dist/js/bootstrap.bundle.min.js';
import 'admin-lte/dist/js/adminlte.min.js';

window.Alpine = Alpine;
Alpine.start();

import { createWorker, PSM } from 'tesseract.js';

let pdfProcessOcrWorker;
window.recognizePdfProcessCrop = async (canvas, mode = 'line') => {
    if (!pdfProcessOcrWorker) {
        pdfProcessOcrWorker = createWorker('eng', 1, {
            workerPath: '/vendor/tesseract/worker.min.js',
            corePath: '/vendor/tesseract/tesseract-core-lstm.wasm.js',
            langPath: '/vendor/tesseract/lang/4.0.0_best_int',
            workerBlobURL: false,
            gzip: true,
        }).then(async (worker) => {
            return worker;
        });
    }

    const worker = await pdfProcessOcrWorker;
    await worker.setParameters({
        tessedit_pageseg_mode: mode === 'sparse' ? PSM.SPARSE_TEXT : PSM.SINGLE_LINE,
        tessedit_char_whitelist: 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789&() /-:;,.',
    });
    const { data } = await worker.recognize(canvas);
    return data.text || '';
};
