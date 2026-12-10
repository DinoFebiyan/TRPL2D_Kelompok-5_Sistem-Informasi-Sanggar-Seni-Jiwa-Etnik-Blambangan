(function () {
    var heic2anyPromise = null;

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

    function toJpegFile(file, options) {
        options = options || {};
        var maxDimension = options.maxDimension || 2000;
        var maxBytes = options.maxBytes || (5 * 1024 * 1024);

        var source = Promise.resolve(file);
        if (isHeic(file)) {
            source = loadHeic2Any().then(function (heic2any) {
                return heic2any({ blob: file, toType: 'image/jpeg', quality: 0.9 });
            }).then(function (result) {
                var blob = Array.isArray(result) ? result[0] : result;
                var baseName = (file.name || 'foto').replace(/\.(heic|heif)$/i, '');
                return new File([blob], baseName + '.jpg', { type: 'image/jpeg' });
            });
        }

        return source.then(function (workingFile) {
            return loadImage(workingFile).then(function (img) {
                var width = img.naturalWidth || img.width;
                var height = img.naturalHeight || img.height;
                var scale = Math.min(1, maxDimension / Math.max(width, height));
                width = Math.max(1, Math.round(width * scale));
                height = Math.max(1, Math.round(height * scale));

                var canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;
                var ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, width, height);
                ctx.drawImage(img, 0, 0, width, height);

                var quality = 0.85;
                return canvasToBlob(canvas, quality).then(function (blob) {
                    function shrink(current) {
                        if (!current || current.size <= maxBytes || quality <= 0.4) {
                            return Promise.resolve(current);
                        }
                        quality = Math.round((quality - 0.1) * 10) / 10;
                        return canvasToBlob(canvas, quality).then(shrink);
                    }
                    return shrink(blob).then(function (finalBlob) {
                        if (!finalBlob) {
                            return workingFile;
                        }
                        var baseName = (file.name || 'foto').replace(/\.[^.]+$/, '');
                        return new File([finalBlob], baseName + '.jpg', {
                            type: 'image/jpeg',
                            lastModified: Date.now()
                        });
                    });
                });
            }).catch(function (err) {
                if (workingFile !== file) {
                    throw err;
                }
                return file;
            });
        });
    }

    window.normalizeImageFiles = function (files, options) {
        var list = Array.prototype.slice.call(files || []);
        var results = [];
        return list.reduce(function (chain, file) {
            return chain.then(function () {
                return toJpegFile(file, options).then(function (normalized) {
                    results.push(normalized);
                }).catch(function (err) {
                    console.error('Normalisasi gambar gagal:', file && file.name, err);
                    results.push(file);
                });
            });
        }, Promise.resolve()).then(function () {
            return results;
        });
    };
})();
