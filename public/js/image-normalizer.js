(function () {
    var heic2anyPromise = null;
    var DEFAULT_THRESHOLD = 2 * 1024 * 1024;

    function loadHeic2Any() {
        if (window.heic2any) {
            return Promise.resolve(window.heic2any);
        }
        if (!heic2anyPromise) {
            heic2anyPromise = new Promise(function (resolve, reject) {
                var script = document.createElement('script');
                script.src = 'https://cdn.jsdelivr.net/npm/heic2any@0.0.4/dist/heic2any.min.js';
                script.onload = function () { resolve(window.heic2any); };
                script.onerror = function () { reject(new Error('Gagal memuat konverter HEIC')); };
                document.head.appendChild(script);
            });
        }
        return heic2anyPromise;
    }

    function isHeic(file) {
        var type = (file.type || '').toLowerCase();
        var name = (file.name || '').toLowerCase();
        return type === 'image/heic' || type === 'image/heif'
            || name.slice(-5) === '.heic' || name.slice(-5) === '.heif';
    }

    function makeAbortError() {
        var err = new Error('Dibatalkan');
        err.name = 'AbortError';
        return err;
    }

    function throwIfAborted(signal) {
        if (signal && signal.aborted) {
            throw makeAbortError();
        }
    }

    function loadImage(file) {
        return new Promise(function (resolve, reject) {
            var url = URL.createObjectURL(file);
            var img = new Image();
            img.onload = function () {
                URL.revokeObjectURL(url);
                resolve(img);
            };
            img.onerror = function () {
                URL.revokeObjectURL(url);
                reject(new Error('Gagal membaca gambar'));
            };
            img.src = url;
        });
    }

    function canvasToBlob(canvas, quality) {
        return new Promise(function (resolve) {
            canvas.toBlob(resolve, 'image/jpeg', quality);
        });
    }

    function baseName(name) {
        return (name || 'foto').replace(/\.[^.]+$/, '');
    }

    function report(handler, data) {
        if (typeof handler === 'function') {
            try {
                handler(data);
            } catch (e) {
                // abaikan error di callback progres
            }
        }
    }

    async function convertHeic(file, signal, onProgress, ctx) {
        throwIfAborted(signal);
        report(onProgress, Object.assign({}, ctx, {
            filePercent: 0.1,
            message: 'Mengonversi HEIC ke JPEG...'
        }));

        var heic2any = await loadHeic2Any();
        throwIfAborted(signal);

        var result = await heic2any({ blob: file, toType: 'image/jpeg', quality: 0.9 });
        throwIfAborted(signal);

        var blob = Array.isArray(result) ? result[0] : result;
        report(onProgress, Object.assign({}, ctx, {
            filePercent: 0.5,
            message: 'Konversi HEIC selesai'
        }));

        return new File([blob], baseName(file.name) + '.jpg', { type: 'image/jpeg' });
    }

    async function compressFile(file, options, signal, onProgress, ctx) {
        var maxDimension = options.maxDimension || 1600;
        var maxBytes = options.maxBytes || 1900000;

        throwIfAborted(signal);
        report(onProgress, Object.assign({}, ctx, {
            filePercent: 0.05,
            message: 'Membaca foto...'
        }));

        var img = await loadImage(file);
        throwIfAborted(signal);

        var width = img.naturalWidth || img.width;
        var height = img.naturalHeight || img.height;
        var scale = Math.min(1, maxDimension / Math.max(width, height));
        width = Math.max(1, Math.round(width * scale));
        height = Math.max(1, Math.round(height * scale));

        report(onProgress, Object.assign({}, ctx, {
            filePercent: 0.25,
            message: 'Menyiapkan kanvas...'
        }));

        var canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        var ctx2d = canvas.getContext('2d');
        ctx2d.fillStyle = '#ffffff';
        ctx2d.fillRect(0, 0, width, height);
        ctx2d.drawImage(img, 0, 0, width, height);
        throwIfAborted(signal);

        var quality = 0.85;
        var blob = await canvasToBlob(canvas, quality);
        report(onProgress, Object.assign({}, ctx, {
            filePercent: 0.5,
            message: 'Mengompres foto...'
        }));

        var attempt = 0;
        while (blob && blob.size > maxBytes && quality > 0.5) {
            throwIfAborted(signal);
            quality = Math.round((quality - 0.1) * 10) / 10;
            blob = await canvasToBlob(canvas, quality);
            attempt++;
            report(onProgress, Object.assign({}, ctx, {
                filePercent: Math.min(0.85, 0.5 + attempt * 0.08),
                message: 'Mengompres foto...'
            }));
        }

        var currentWidth = width;
        var currentHeight = height;
        while (blob && blob.size > maxBytes && Math.max(currentWidth, currentHeight) > 800) {
            throwIfAborted(signal);
            currentWidth = Math.max(1, Math.round(currentWidth * 0.85));
            currentHeight = Math.max(1, Math.round(currentHeight * 0.85));

            var resizedCanvas = document.createElement('canvas');
            resizedCanvas.width = currentWidth;
            resizedCanvas.height = currentHeight;
            var resizedCtx = resizedCanvas.getContext('2d');
            resizedCtx.fillStyle = '#ffffff';
            resizedCtx.fillRect(0, 0, currentWidth, currentHeight);
            resizedCtx.drawImage(img, 0, 0, currentWidth, currentHeight);

            blob = await canvasToBlob(resizedCanvas, Math.max(0.5, quality));
            report(onProgress, Object.assign({}, ctx, {
                filePercent: 0.9,
                message: 'Memperkecil dimensi...'
            }));
        }

        if (!blob) {
            return file;
        }

        report(onProgress, Object.assign({}, ctx, {
            filePercent: 1,
            message: 'Selesai'
        }));

        return new File([blob], baseName(file.name) + '.jpg', {
            type: 'image/jpeg',
            lastModified: Date.now()
        });
    }

    window.normalizeImageFiles = async function (files, options) {
        options = options || {};
        var signal = options.signal;
        var onProgress = options.onProgress;
        var maxBytes = options.maxBytes || 1900000;
        var compressThreshold = options.compressThreshold || DEFAULT_THRESHOLD;

        var list = Array.prototype.slice.call(files || []);
        var tasks = list.map(function (file) {
            var heic = isHeic(file);
            var needsCompress = file.size > compressThreshold;
            return { file: file, heic: heic, process: heic || needsCompress };
        });

        var toProcess = tasks.filter(function (task) { return task.process; });
        var totalToProcess = toProcess.length;
        var results = list.slice();
        var done = 0;
        var compressed = 0;
        var converted = 0;

        if (totalToProcess === 0) {
            return {
                files: results,
                total: list.length,
                processed: 0,
                compressed: 0,
                converted: 0
            };
        }

        var processIndex = 0;

        async function runTask(task) {
            var indexInProcess = processIndex;
            processIndex++;

            var fileIndex = list.indexOf(task.file);
            var ctx = {
                fileIndex: fileIndex,
                fileCount: list.length,
                fileName: task.file.name,
                processIndex: indexInProcess + 1,
                processCount: totalToProcess
            };

            function basePercent(filePercent) {
                var clamped = Math.max(0, Math.min(1, filePercent));
                return ((indexInProcess + clamped) / totalToProcess) * 100;
            }

            function localProgress(data) {
                var payload = Object.assign({}, data);
                payload.overallPercent = basePercent(payload.filePercent || 0);
                payload.processed = done;
                payload.processCount = totalToProcess;
                report(onProgress, payload);
            }

            var working = task.file;
            if (task.heic) {
                working = await convertHeic(task.file, signal, localProgress,
                    Object.assign({}, ctx, { overallPercent: basePercent(0) }));
                converted++;
            }

            throwIfAborted(signal);

            var result = working;
            if (working.size > maxBytes) {
                result = await compressFile(working, options, signal, localProgress,
                    Object.assign({}, ctx, { overallPercent: basePercent(0.5) }));
                compressed++;
            }

            results[fileIndex] = result;
            done++;
            report(onProgress, Object.assign({}, ctx, {
                overallPercent: basePercent(1),
                filePercent: 1,
                processed: done,
                processCount: totalToProcess,
                processedFile: result,
                message: 'Selesai'
            }));
        }

        for (var i = 0; i < tasks.length; i++) {
            if (tasks[i].process) {
                await runTask(tasks[i]);
            }
        }

        return {
            files: results,
            total: list.length,
            processed: totalToProcess,
            compressed: compressed,
            converted: converted
        };
    };
})();
