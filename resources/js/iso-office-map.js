export function createIsoOfficeRenderer(canvas, options = {}) {
    const ctx = canvas.getContext('2d');
    const imageCache = new Map();

    const state = {
        buildings: options.buildings || [],
        live: options.live || { avatars: [], building_counts: {}, room_counts: {} },
        viewMode: 'campus', // 'campus' | 'building'
        selectedBuildingId: options.buildings?.[0]?.id || null,
        selectedFloor: 1,
        selectedRoomId: null,
        selectedAvatarId: null,
        hoveredTarget: null,
        showNpcs: options.showNpcs ?? true,
        zoom: 1,
        panX: 0,
        panY: 0,
        dragging: false,
        dragMoved: false,
        lastPointerX: 0,
        lastPointerY: 0,
        hitRegions: [],
        animFrameId: null,
        destroyed: false,
    };

    const onSelectBuilding = options.onSelectBuilding || (() => {});
    const onSelectRoom = options.onSelectRoom || (() => {});
    const onSelectAvatar = options.onSelectAvatar || (() => {});

    function shade(hex, delta) {
        if (!hex || !hex.startsWith('#')) return '#334155';
        const num = parseInt(hex.slice(1), 16);
        const r = Math.min(255, Math.max(0, (num >> 16) + delta));
        const g = Math.min(255, Math.max(0, ((num >> 8) & 0xff) + delta));
        const b = Math.min(255, Math.max(0, (num & 0xff) + delta));
        return `rgb(${r},${g},${b})`;
    }

    function getImage(url) {
        if (!url) return null;
        if (imageCache.has(url)) {
            return imageCache.get(url);
        }
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.src = url;
        imageCache.set(url, img);
        return img;
    }

    function getProjectionParams() {
        const w = canvas.clientWidth || 960;
        const h = canvas.clientHeight || 560;
        if (state.viewMode === 'campus') {
            const baseScale = Math.min(w / 1080, h / 590) * 0.72 * state.zoom;
            return {
                originX: w * 0.5 + state.panX,
                originY: h * 0.11 + state.panY,
                scale: baseScale,
            };
        }
        const baseScale = Math.min(w / 760, h / 520) * 0.72 * state.zoom;
        return {
            originX: w * 0.5 + state.panX,
            originY: h * 0.14 + state.panY,
            scale: baseScale,
        };
    }

    function iso(x, y, z = 0) {
        const { originX, originY, scale } = getProjectionParams();
        return {
            x: originX + (x - y) * 0.9 * scale,
            y: originY + (x + y) * 0.45 * scale - z * scale * 1.15,
        };
    }

    function polyPath(points) {
        ctx.beginPath();
        points.forEach((p, idx) => {
            if (idx === 0) ctx.moveTo(p.x, p.y);
            else ctx.lineTo(p.x, p.y);
        });
        ctx.closePath();
    }

    function drawFlatQuad(x, y, z, w, h, fill, stroke = null, lineWidth = 1) {
        const pts = [iso(x, y, z), iso(x + w, y, z), iso(x + w, y + h, z), iso(x, y + h, z)];
        polyPath(pts);
        if (fill) {
            ctx.fillStyle = fill;
            ctx.fill();
        }
        if (stroke) {
            ctx.strokeStyle = stroke;
            ctx.lineWidth = lineWidth;
            ctx.stroke();
        }
        return pts;
    }

    function drawPrism(x, y, z, w, h, dz, topColor, leftColor, rightColor, strokeColor = 'rgba(15,23,42,0.45)') {
        const top = [iso(x, y, z + dz), iso(x + w, y, z + dz), iso(x + w, y + h, z + dz), iso(x, y + h, z + dz)];
        const left = [iso(x, y + h, z), iso(x + w, y + h, z), iso(x + w, y + h, z + dz), iso(x, y + h, z + dz)];
        const right = [iso(x + w, y, z), iso(x + w, y + h, z), iso(x + w, y + h, z + dz), iso(x + w, y, z + dz)];

        polyPath(left);
        ctx.fillStyle = leftColor;
        ctx.fill();
        if (strokeColor) {
            ctx.strokeStyle = strokeColor;
            ctx.lineWidth = 0.8;
            ctx.stroke();
        }

        polyPath(right);
        ctx.fillStyle = rightColor;
        ctx.fill();
        if (strokeColor) {
            ctx.strokeStyle = strokeColor;
            ctx.lineWidth = 0.8;
            ctx.stroke();
        }

        polyPath(top);
        ctx.fillStyle = topColor;
        ctx.fill();
        if (strokeColor) {
            ctx.strokeStyle = strokeColor;
            ctx.lineWidth = 0.8;
            ctx.stroke();
        }

        return { top, left, right };
    }

    function drawTree(x, y, scaleFactor = 1) {
        drawFlatQuad(x - 3, y - 3, 0.2, 10, 10, 'rgba(2,6,23,0.35)');
        drawPrism(x, y, 0, 4 * scaleFactor, 4 * scaleFactor, 9 * scaleFactor, '#92400e', '#78350f', '#451a03', null);
        drawPrism(x - 4 * scaleFactor, y - 4 * scaleFactor, 9 * scaleFactor, 12 * scaleFactor, 12 * scaleFactor, 11 * scaleFactor, '#22c55e', '#16a34a', '#15803d', 'rgba(20,83,45,0.4)');
        drawPrism(x - 2 * scaleFactor, y - 2 * scaleFactor, 20 * scaleFactor, 8 * scaleFactor, 8 * scaleFactor, 6 * scaleFactor, '#4ade80', '#22c55e', '#16a34a', null);
    }

    function drawBuildingWindows(x, y, w, h, floors, zPerFloor, isLeftFace = true) {
        const cols = Math.max(2, Math.floor((isLeftFace ? w : h) / 28));
        for (let fl = 0; fl < floors; fl++) {
            const zBase = fl * zPerFloor + 6;
            for (let c = 0; c < cols; c++) {
                const offset = 10 + c * 24;
                if (isLeftFace && offset + 12 < w) {
                    const p1 = iso(x + offset, y + h + 0.3, zBase);
                    const p2 = iso(x + offset + 12, y + h + 0.3, zBase);
                    const p3 = iso(x + offset + 12, y + h + 0.3, zBase + 7);
                    const p4 = iso(x + offset, y + h + 0.3, zBase + 7);
                    polyPath([p1, p2, p3, p4]);
                    ctx.fillStyle = fl === 0 ? '#bae6fd' : (fl === 1 ? '#fef08a' : '#bbf7d0');
                    ctx.fill();
                } else if (!isLeftFace && offset + 12 < h) {
                    const p1 = iso(x + w + 0.3, y + offset, zBase);
                    const p2 = iso(x + w + 0.3, y + offset + 12, zBase);
                    const p3 = iso(x + w + 0.3, y + offset + 12, zBase + 7);
                    const p4 = iso(x + w + 0.3, y + offset, zBase + 7);
                    polyPath([p1, p2, p3, p4]);
                    ctx.fillStyle = fl === 0 ? '#7dd3fc' : (fl === 1 ? '#fde047' : '#86efac');
                    ctx.fill();
                }
            }
        }
    }

    function measurePillLabel(line1, line2 = null) {
        ctx.save();
        ctx.font = '700 10px "Plus Jakarta Sans", sans-serif';
        const w1 = ctx.measureText(line1).width;
        ctx.font = '600 9px "Plus Jakarta Sans", sans-serif';
        const w2 = line2 ? ctx.measureText(line2).width : 0;
        ctx.restore();
        return {
            boxW: Math.max(w1, w2) + 18,
            boxH: line2 ? 32 : 20,
        };
    }

    function drawPillLabel(cx, cy, line1, line2 = null, accent = '#3b82f6', active = false) {
        ctx.save();
        const { boxW, boxH } = measurePillLabel(line1, line2);
        const rx = cx - boxW / 2;
        const ry = cy - boxH / 2;

        ctx.fillStyle = active ? 'rgba(15, 23, 42, 0.96)' : 'rgba(15, 23, 42, 0.9)';
        ctx.strokeStyle = active ? accent : 'rgba(148, 163, 184, 0.55)';
        ctx.lineWidth = active ? 1.6 : 1;
        ctx.beginPath();
        ctx.roundRect(rx, ry, boxW, boxH, 8);
        ctx.fill();
        ctx.stroke();

        ctx.textAlign = 'center';
        ctx.fillStyle = '#f8fafc';
        ctx.font = '700 10px "Plus Jakarta Sans", sans-serif';
        ctx.fillText(line1, cx, ry + (line2 ? 13 : 13.5));

        if (line2) {
            ctx.fillStyle = accent;
            ctx.font = '600 9px "Plus Jakarta Sans", sans-serif';
            ctx.fillText(line2, cx, ry + 25);
        }
        ctx.restore();
    }

    function drawOverlayLabels(labels) {
        const placed = [];
        labels.forEach((lbl) => {
            const { boxW, boxH } = measurePillLabel(lbl.line1, lbl.line2);
            const anchorX = lbl.cx;
            const anchorY = lbl.cy;
            let cx = anchorX;
            let cy = anchorY;

            for (let attempt = 0; attempt < 12; attempt++) {
                const collides = placed.some(
                    (p) =>
                        Math.abs(cx - p.cx) < (boxW + p.boxW) * 0.5 + 4 &&
                        Math.abs(cy - p.cy) < (boxH + p.boxH) * 0.5 + 3
                );
                if (!collides) break;
                const step = Math.ceil((attempt + 1) / 2) * 24;
                cy = anchorY + (attempt % 2 === 0 ? -step : step);
            }

            if (Math.abs(cy - anchorY) > 6) {
                ctx.save();
                ctx.strokeStyle = lbl.accent || 'rgba(148, 163, 184, 0.6)';
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.moveTo(anchorX, anchorY);
                ctx.lineTo(cx, cy);
                ctx.stroke();
                ctx.fillStyle = lbl.accent || '#e2e8f0';
                ctx.beginPath();
                ctx.arc(anchorX, anchorY, 2.5, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();
            }

            placed.push({ cx, cy, boxW, boxH });
            drawPillLabel(cx, cy, lbl.line1, lbl.line2, lbl.accent, lbl.active);
        });
    }

    function gpsColor(status) {
        if (status === 'valid') return '#10b981';
        if (status === 'weak_signal') return '#f59e0b';
        if (status === 'out_of_range') return '#ef4444';
        return '#94a3b8';
    }

    function formatTimer(iso) {
        if (!iso) return '00:00';
        const diff = Math.max(0, Math.floor((Date.now() - new Date(iso).getTime()) / 1000));
        const h = Math.floor(diff / 3600);
        const m = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
        const s = String(diff % 60).padStart(2, '0');
        return h > 0 ? `${h}:${m}:${s}` : `${m}:${s}`;
    }

    function truncate(text, max) {
        if (!text) return '';
        return text.length > max ? `${text.slice(0, max - 1)}…` : text;
    }

    // ==================== NPC SISWA (LINGKUNGAN SEKOLAH HIDUP) ====================
    const CAMPUS_NPCS = [
        // Koridor Tengah Vertikal (berjalan antar gedung)
        { type: 'walk', x1: 235, y1: 55, x2: 235, y2: 210, speed: 0.22, phase: 0.2, hair: '#1e293b', bottom: '#475569', pack: '#2563eb' },
        { type: 'walk', x1: 295, y1: 210, x2: 295, y2: 65, speed: 0.19, phase: 1.5, hair: '#451a03', bottom: '#1e3a8a', pack: '#dc2626' },
        { type: 'walk', x1: 255, y1: 225, x2: 255, y2: 395, speed: 0.24, phase: 2.3, hair: '#0f172a', bottom: '#475569', pack: '#059669' },
        { type: 'walk', x1: 285, y1: 410, x2: 285, y2: 560, speed: 0.2, phase: 0.9, hair: '#78350f', bottom: '#1e3a8a', pack: '#f59e0b' },
        // Koridor Tengah Horizontal (Gedung 2 <-> Gedung 1 <-> Gedung 6)
        { type: 'walk', x1: 55, y1: 208, x2: 230, y2: 208, speed: 0.21, phase: 1.1, hair: '#1e293b', bottom: '#475569', pack: '#3b82f6' },
        { type: 'walk', x1: 240, y1: 212, x2: 430, y2: 212, speed: 0.18, phase: 2.8, hair: '#0f172a', bottom: '#1e3a8a', pack: '#8b5cf6' },
        { type: 'walk', x1: 430, y1: 206, x2: 590, y2: 206, speed: 0.23, phase: 0.5, hair: '#451a03', bottom: '#475569', pack: '#10b981' },
        // Koridor Selatan (Gedung 3 <-> Gedung 4 <-> Gedung 8)
        { type: 'walk', x1: 60, y1: 406, x2: 290, y2: 406, speed: 0.2, phase: 3.1, hair: '#1e293b', bottom: '#1e3a8a', pack: '#ec4899' },
        { type: 'walk', x1: 310, y1: 408, x2: 530, y2: 408, speed: 0.17, phase: 1.8, hair: '#78350f', bottom: '#475569', pack: '#0ea5e9' },
        { type: 'walk', x1: 440, y1: 260, x2: 440, y2: 405, speed: 0.21, phase: 2.2, hair: '#0f172a', bottom: '#1e3a8a', pack: '#eab308' },
        // Lapangan Basket (main basket)
        { type: 'walk', x1: 140, y1: 142, x2: 192, y2: 168, speed: 0.55, phase: 0.4, hair: '#1e293b', bottom: '#1e3a8a', sport: true },
        { type: 'walk', x1: 190, y1: 140, x2: 145, y2: 168, speed: 0.52, phase: 1.9, hair: '#451a03', bottom: '#475569', sport: true },
        { type: 'walk', x1: 155, y1: 136, x2: 185, y2: 155, speed: 0.48, phase: 3.0, hair: '#0f172a', bottom: '#1e3a8a', sport: true },
        { type: 'walk', x1: 165, y1: 170, x2: 165, y2: 142, speed: 0.5, phase: 2.5, hair: '#78350f', bottom: '#475569', sport: true },
        // Lapangan Voli / Tengah
        { type: 'walk', x1: 248, y1: 138, x2: 268, y2: 162, speed: 0.42, phase: 0.8, hair: '#1e293b', bottom: '#1e3a8a', sport: true },
        { type: 'walk', x1: 294, y1: 160, x2: 274, y2: 138, speed: 0.45, phase: 2.1, hair: '#451a03', bottom: '#475569', sport: true },
        // Lapangan Sepak Bola Hijau
        { type: 'walk', x1: 118, y1: 332, x2: 178, y2: 378, speed: 0.58, phase: 0.3, hair: '#0f172a', bottom: '#1e3a8a', sport: true },
        { type: 'walk', x1: 175, y1: 376, x2: 122, y2: 335, speed: 0.54, phase: 1.7, hair: '#1e293b', bottom: '#475569', sport: true },
        { type: 'walk', x1: 195, y1: 330, x2: 258, y2: 378, speed: 0.6, phase: 2.9, hair: '#451a03', bottom: '#1e3a8a', sport: true },
        { type: 'walk', x1: 256, y1: 372, x2: 202, y2: 334, speed: 0.5, phase: 0.9, hair: '#78350f', bottom: '#475569', sport: true },
        { type: 'walk', x1: 112, y1: 355, x2: 126, y2: 355, speed: 0.35, phase: 1.2, hair: '#0f172a', bottom: '#0f172a', sport: true },
        { type: 'walk', x1: 266, y1: 355, x2: 276, y2: 355, speed: 0.35, phase: 2.4, hair: '#1e293b', bottom: '#0f172a', sport: true },
        // Area Kantin 1, 2, 3, 4 (nongkrong / istirahat)
        { type: 'idle', x: 56, y: 262, phase: 0.4, hair: '#1e293b', bottom: '#475569', pack: '#f97316' },
        { type: 'idle', x: 72, y: 264, phase: 1.3, hair: '#451a03', bottom: '#1e3a8a', pack: '#2563eb' },
        { type: 'idle', x: 112, y: 318, phase: 2.0, hair: '#0f172a', bottom: '#475569', pack: '#10b981' },
        { type: 'idle', x: 472, y: 236, phase: 0.7, hair: '#78350f', bottom: '#1e3a8a', pack: '#ec4899' },
        { type: 'idle', x: 492, y: 238, phase: 2.6, hair: '#1e293b', bottom: '#475569', pack: '#6366f1' },
        { type: 'idle', x: 438, y: 392, phase: 1.4, hair: '#0f172a', bottom: '#1e3a8a', pack: '#eab308' },
    ];

    function drawStudentNpc(worldX, worldY, worldZ, npc, timeSec, walking = true, scale = 0.66) {
        const phase = npc.phase || 0;
        const activity = npc.activity || (walking ? 'walk' : 'idle');
        const stride = walking ? Math.sin(timeSec * 6.5 + phase) : 0;
        const bob = walking
            ? Math.abs(Math.cos(timeSec * 6.5 + phase)) * 1.8
            : activity === 'exercise'
                ? Math.abs(Math.sin(timeSec * 5.2 + phase)) * 2.8
                : activity === 'pray'
                    ? Math.sin(timeSec * 1.8 + phase) * 2.2
                    : Math.sin(timeSec * 2.8 + phase) * 1.1;
        const pos = iso(worldX, worldY, worldZ);

        // Shadow
        ctx.save();
        ctx.beginPath();
        ctx.ellipse(pos.x, pos.y + 1, 5.5 * scale, 2.8 * scale, 0, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(2,6,23,0.42)';
        ctx.fill();
        ctx.restore();

        // Legs (celana/rok seragam)
        ctx.fillStyle = npc.bottom || '#334155';
        ctx.fillRect(pos.x - 3.2 * scale, pos.y - 6.5 * scale + stride * 1.5, 2.6 * scale, 6.5 * scale);
        ctx.fillRect(pos.x + 0.6 * scale, pos.y - 6.5 * scale - stride * 1.5, 2.6 * scale, 6.5 * scale);

        // Backpack
        if (npc.pack) {
            ctx.fillStyle = npc.pack;
            ctx.fillRect(pos.x - 6.2 * scale, pos.y - 14.5 * scale + bob, 2.5 * scale, 7 * scale);
        }

        // Torso (seragam putih / olahraga)
        ctx.beginPath();
        ctx.roundRect(pos.x - 5 * scale, pos.y - 16 * scale + bob, 10 * scale, 10 * scale, 2.8 * scale);
        ctx.fillStyle = npc.sport ? '#38bdf8' : '#f8fafc';
        ctx.fill();
        ctx.strokeStyle = npc.sport ? '#0284c7' : '#cbd5e1';
        ctx.lineWidth = 0.9;
        ctx.stroke();

        // Animated Arms sesuai aktivitas di ruangan
        const armColor = npc.sport ? '#0284c7' : '#e2e8f0';
        ctx.fillStyle = armColor;
        if (activity === 'type') {
            const lArm = Math.sin(timeSec * 16 + phase) * 2.2 * scale;
            const rArm = Math.cos(timeSec * 16 + phase) * 2.2 * scale;
            ctx.fillRect(pos.x - 7.2 * scale, pos.y - 14 * scale + bob + lArm, 2.4 * scale, 5.5 * scale);
            ctx.fillRect(pos.x + 4.8 * scale, pos.y - 14 * scale + bob + rArm, 2.4 * scale, 5.5 * scale);
        } else if (activity === 'write') {
            const rWave = Math.sin(timeSec * 9 + phase) * 2 * scale;
            const raiseHand = Math.sin(timeSec * 1.1 + phase) > 0.82;
            ctx.fillRect(pos.x - 7.2 * scale, pos.y - 14 * scale + bob, 2.3 * scale, 5.5 * scale);
            if (raiseHand) {
                ctx.fillRect(pos.x + 4.8 * scale, pos.y - 21 * scale + bob, 2.3 * scale, 7.5 * scale);
            } else {
                ctx.fillRect(pos.x + 4.8 * scale, pos.y - 14 * scale + bob + rWave, 2.3 * scale, 5.5 * scale);
            }
        } else if (activity === 'speak' || activity === 'exercise') {
            const wave = Math.sin(timeSec * 6 + phase) * 3.5 * scale;
            ctx.fillRect(pos.x - 7.2 * scale, pos.y - 16 * scale + bob - Math.abs(wave), 2.3 * scale, 6 * scale);
            ctx.fillRect(pos.x + 4.8 * scale, pos.y - 16 * scale + bob - Math.abs(wave * 0.8), 2.3 * scale, 6 * scale);
        } else if (activity === 'read') {
            ctx.fillRect(pos.x - 6.8 * scale, pos.y - 13 * scale + bob, 2.2 * scale, 5 * scale);
            ctx.fillRect(pos.x + 4.6 * scale, pos.y - 13 * scale + bob, 2.2 * scale, 5 * scale);
            // Open book prop in front
            ctx.fillStyle = '#fef3c7';
            ctx.fillRect(pos.x - 4 * scale, pos.y - 12 * scale + bob, 8 * scale, 3.5 * scale);
        } else {
            ctx.fillRect(pos.x - 7 * scale, pos.y - 14.5 * scale + bob + stride * 1.2, 2.2 * scale, 5.5 * scale);
            ctx.fillRect(pos.x + 4.8 * scale, pos.y - 14.5 * scale + bob - stride * 1.2, 2.2 * scale, 5.5 * scale);
        }

        // Head
        const headY = pos.y - 21 * scale + bob;
        const headR = 5.4 * scale;
        ctx.beginPath();
        ctx.arc(pos.x, headY, headR, 0, Math.PI * 2);
        ctx.fillStyle = '#fed7aa';
        ctx.fill();

        // Hair cap
        ctx.beginPath();
        ctx.arc(pos.x, headY - 1 * scale, headR + 0.3, Math.PI, Math.PI * 2);
        ctx.fillStyle = npc.hair || '#1e293b';
        ctx.fill();

        // Micro activity icon (tanya/ngobrol/ide)
        if (activity === 'write' && Math.sin(timeSec * 1.1 + phase) > 0.82) {
            ctx.fillStyle = '#facc15';
            ctx.beginPath();
            ctx.arc(pos.x + 6 * scale, headY - 6 * scale, 2.6 * scale, 0, Math.PI * 2);
            ctx.fill();
        } else if (activity === 'speak' && Math.sin(timeSec * 3 + phase) > 0) {
            ctx.strokeStyle = '#38bdf8';
            ctx.lineWidth = 1.2;
            ctx.beginPath();
            ctx.arc(pos.x + 7 * scale, headY - 3 * scale, 3.5 * scale, -0.7, 0.7);
            ctx.stroke();
        }
    }

    function drawCampusNpcsAndBalls(timeSec) {
        if (!state.showNpcs) return;

        CAMPUS_NPCS.forEach((npc) => {
            if (npc.type === 'walk') {
                const t = (Math.sin(timeSec * npc.speed + npc.phase) + 1) * 0.5;
                const wx = npc.x1 + (npc.x2 - npc.x1) * t;
                const wy = npc.y1 + (npc.y2 - npc.y1) * t;
                drawStudentNpc(wx, wy, 0.8, npc, timeSec, true, 0.62);
            } else {
                drawStudentNpc(npc.x, npc.y, 0.8, npc, timeSec, false, 0.62);
            }
        });

        // Bola Basket memantul di Lapangan Basket
        const bx = 167 + Math.sin(timeSec * 1.8) * 18;
        const by = 156 + Math.cos(timeSec * 1.4) * 10;
        const bz = Math.abs(Math.sin(timeSec * 4.2)) * 8 + 1;
        const bPos = iso(bx, by, bz);
        ctx.beginPath();
        ctx.arc(bPos.x, bPos.y, 2.6, 0, Math.PI * 2);
        ctx.fillStyle = '#f97316';
        ctx.fill();

        // Bola Sepak bergerak di Lapangan Bola Hijau
        const sx = 190 + Math.sin(timeSec * 1.5) * 48;
        const sy = 355 + Math.cos(timeSec * 2.1) * 18;
        const sPos = iso(sx, sy, 1);
        ctx.beginPath();
        ctx.arc(sPos.x, sPos.y, 2.8, 0, Math.PI * 2);
        ctx.fillStyle = '#ffffff';
        ctx.fill();
        ctx.strokeStyle = '#0f172a';
        ctx.lineWidth = 0.8;
        ctx.stroke();
    }

    function drawRoomStudentNpcs(room, timeSec) {
        if (!state.showNpcs) return;
        const rx = room.iso_x;
        const ry = room.iso_y;
        const rw = room.iso_w;
        const rh = room.iso_h;
        const preset = room.props?.preset || 'classroom';

        const palette = [
            { hair: '#1e293b', bottom: '#1e3a8a' },
            { hair: '#451a03', bottom: '#475569' },
            { hair: '#0f172a', bottom: '#1e3a8a' },
            { hair: '#78350f', bottom: '#475569' },
        ];

        if (preset === 'classroom') {
            const cols = rw > 120 ? 3 : 2;
            const rows = 2;
            let n = 0;
            for (let r = 0; r < rows; r++) {
                for (let c = 0; c < cols; c++) {
                    const dx = rx + 42 + c * 24;
                    const dy = ry + 16 + r * 26;
                    if (dx + 16 < rx + rw - 6 && dy + 16 < ry + rh - 6 && (r + c + room.id) % 4 !== 0) {
                        const style = palette[n % palette.length];
                        drawStudentNpc(dx + 7, dy + 14, 3, { ...style, activity: 'write', phase: n * 1.1 + room.id }, timeSec, false, 0.72);
                        n++;
                    }
                }
            }
            // 1 siswa berjalan antara bangku & papan tulis
            const wt = (Math.sin(timeSec * 0.75 + room.id) + 1) * 0.5;
            const wx = rx + 12 + wt * Math.min(34, rw * 0.32);
            const wy = ry + 34 + Math.sin(wt * Math.PI) * 14;
            drawStudentNpc(wx, wy, 1, { ...palette[1], activity: 'walk', phase: room.id * 0.7 }, timeSec, true, 0.72);
        } else if (preset === 'computer_lab') {
            let n = 0;
            for (let row = 0; row < 2; row++) {
                for (let col = 0; col < 2; col++) {
                    const px = rx + 18 + col * 36;
                    const py = ry + 18 + row * 28;
                    if (px + 24 < rx + rw && py + 22 < ry + rh) {
                        const style = palette[n % palette.length];
                        drawStudentNpc(px + 11, py + 17, 3, { ...style, activity: 'type', phase: n * 1.3 + room.id }, timeSec, false, 0.72);
                        n++;
                    }
                }
            }
            // 1 siswa berjalan mengecek rak server / antar meja lab
            const lt = (Math.sin(timeSec * 0.65 + room.id) + 1) * 0.5;
            drawStudentNpc(rx + 28 + lt * Math.max(15, rw - 52), ry + rh - 16, 1, { ...palette[2], activity: 'walk', phase: room.id }, timeSec, true, 0.72);
        } else if (preset === 'library') {
            drawStudentNpc(rx + 30, ry + rh - 18, 2, { ...palette[0], activity: 'read', phase: 0.5 }, timeSec, false, 0.72);
            drawStudentNpc(rx + 50, ry + rh - 18, 2, { ...palette[1], activity: 'read', phase: 1.7 }, timeSec, false, 0.72);
            // Siswa mencari buku di antara rak buku
            const bt = (Math.sin(timeSec * 0.7 + room.id) + 1) * 0.5;
            drawStudentNpc(rx + 16 + bt * 50, ry + 26, 1, { ...palette[3], activity: 'walk', phase: 2.1 }, timeSec, true, 0.72);
        } else if (preset === 'mushola') {
            drawStudentNpc(rx + 34, ry + 26, 1, { ...palette[0], activity: 'pray', phase: 0.4 }, timeSec, false, 0.7);
            drawStudentNpc(rx + 34, ry + 46, 1, { ...palette[2], activity: 'pray', phase: 1.2 }, timeSec, false, 0.7);
        } else if (preset === 'aula') {
            // 1 siswa presentasi / berbicara di podium panggung
            drawStudentNpc(rx + rw * 0.48, ry + 28, 7, { ...palette[0], activity: 'speak', phase: 0.3 }, timeSec, false, 0.72);
            for (let c = 0; c < 4; c++) {
                drawStudentNpc(rx + 21 + c * 22, ry + 54, 3, { ...palette[c % palette.length], activity: 'write', phase: c * 0.9 }, timeSec, false, 0.7);
            }
        } else if (preset === 'gym') {
            const gt1 = (Math.sin(timeSec * 1.1 + room.id) + 1) * 0.5;
            const gt2 = (Math.cos(timeSec * 0.95 + room.id) + 1) * 0.5;
            drawStudentNpc(rx + 20 + gt1 * Math.max(20, rw - 44), ry + 28, 1, { ...palette[0], sport: true, activity: 'walk', phase: 0.6 }, timeSec, true, 0.72);
            drawStudentNpc(rx + 22 + gt2 * Math.max(20, rw - 46), ry + rh - 16, 1, { ...palette[1], sport: true, activity: 'exercise', phase: 1.9 }, timeSec, false, 0.72);
        } else if (preset === 'sewing_lab') {
            for (let col = 0; col < 2; col++) {
                drawStudentNpc(rx + 26 + col * 36, ry + 36, 3, { ...palette[col], activity: 'type', phase: col * 1.4 }, timeSec, false, 0.72);
            }
            const st = (Math.sin(timeSec * 0.7 + room.id) + 1) * 0.5;
            drawStudentNpc(rx + 30 + st * Math.max(15, rw - 52), ry + rh - 14, 1, { ...palette[2], activity: 'walk', phase: 1.2 }, timeSec, true, 0.72);
        } else if (preset === 'office' && (room.name.toLowerCase().includes('tu') || room.name.toLowerCase().includes('jalur'))) {
            const ot = (Math.sin(timeSec * 0.8 + room.id) + 1) * 0.5;
            drawStudentNpc(rx + 24 + ot * Math.max(18, rw * 0.45), ry + rh * 0.72, 1, { ...palette[0], pack: '#3b82f6', activity: 'walk', phase: 0.8 }, timeSec, true, 0.72);
        }
    }

    function drawCharacter(worldX, worldY, worldZ, avatar, idx, timeSec, compact = false, bubbleQueue = null) {
        const bob = Math.sin(timeSec * 3.4 + idx * 1.4) * (compact ? 1.5 : 2.5);
        const pos = iso(worldX, worldY, worldZ);
        const color = gpsColor(avatar.gps_status);
        const pulse = (Math.sin(timeSec * 4 + idx) + 1) * 0.5;

        // GPS floor pulse ring
        ctx.save();
        ctx.beginPath();
        ctx.ellipse(pos.x, pos.y + 2, (compact ? 9 : 14) + pulse * 5, (compact ? 5 : 7) + pulse * 2.5, 0, 0, Math.PI * 2);
        ctx.strokeStyle = color;
        ctx.globalAlpha = 0.7 - pulse * 0.45;
        ctx.lineWidth = 2;
        ctx.stroke();
        ctx.restore();

        // Ground shadow
        ctx.save();
        ctx.beginPath();
        ctx.ellipse(pos.x, pos.y + 1, compact ? 6 : 9, compact ? 3 : 4.5, 0, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(2,6,23,0.45)';
        ctx.fill();
        ctx.restore();

        const scale = compact ? 0.72 : 1;
        const bodyColor = avatar.role === 'staff' ? '#6366f1' : (avatar.role === 'admin' ? '#f59e0b' : '#2563eb');
        const darkBody = avatar.role === 'staff' ? '#4338ca' : (avatar.role === 'admin' ? '#d97706' : '#1d4ed8');

        // Legs
        ctx.fillStyle = '#1e293b';
        ctx.fillRect(pos.x - 4 * scale, pos.y - 7 * scale + bob * 0.3, 3 * scale, 7 * scale);
        ctx.fillRect(pos.x + 1 * scale, pos.y - 7 * scale - bob * 0.3, 3 * scale, 7 * scale);

        // Torso
        ctx.beginPath();
        ctx.roundRect(pos.x - 7 * scale, pos.y - 20 * scale + bob, 14 * scale, 14 * scale, 4 * scale);
        ctx.fillStyle = bodyColor;
        ctx.fill();
        ctx.strokeStyle = darkBody;
        ctx.lineWidth = 1.2;
        ctx.stroke();

        // Head / Avatar photo
        const headR = 9.5 * scale;
        const headY = pos.y - 29 * scale + bob;
        ctx.save();
        ctx.beginPath();
        ctx.arc(pos.x, headY, headR + 1.5, 0, Math.PI * 2);
        ctx.fillStyle = color;
        ctx.fill();

        ctx.beginPath();
        ctx.arc(pos.x, headY, headR, 0, Math.PI * 2);
        ctx.clip();

        const img = getImage(avatar.avatar_url);
        if (img && img.complete && img.naturalWidth > 0) {
            ctx.drawImage(img, pos.x - headR, headY - headR, headR * 2, headR * 2);
        } else {
            ctx.fillStyle = '#0f172a';
            ctx.fillRect(pos.x - headR, headY - headR, headR * 2, headR * 2);
        }
        ctx.restore();

        if (!compact) {
            const label = `${truncate(avatar.name, 13)} • ${formatTimer(avatar.entered_at_iso)}`;
            if (bubbleQueue) {
                bubbleQueue.push({
                    cx: pos.x,
                    cy: headY - 24,
                    line1: label,
                    line2: truncate(avatar.activity_note, 20),
                    accent: color,
                    active: state.selectedAvatarId === avatar.activity_id,
                });
            } else {
                drawPillLabel(pos.x, headY - 24, label, truncate(avatar.activity_note, 20), color, state.selectedAvatarId === avatar.activity_id);
            }
        }

        return { cx: pos.x, cy: headY, r: compact ? 14 : 22 };
    }

    // ==================== RENDER OVERVIEW SEKOLAH ====================
    function renderSchoolOverview(timeSec) {
        const labelQueue = [];

        // Landasan Sekolah (0..680, 0..660)
        drawPrism(0, 0, -10, 680, 660, 10, '#162436', '#0f172a', '#0a101d', '#334155');
        drawFlatQuad(14, 14, 0.2, 652, 632, '#1a2e28', 'rgba(51,65,85,0.45)', 1);

        // Jalan & Jalur Penghubung Sekolah
        drawFlatQuad(218, 25, 0.4, 102, 575, '#334155'); // Koridor tengah vertikal
        drawFlatQuad(35, 198, 0.4, 595, 24, '#334155'); // Koridor tengah horizontal
        drawFlatQuad(35, 398, 0.4, 540, 20, '#334155'); // Koridor selatan lapangan bola

        // Landmark: GEDUNG G UNIV DJUANDA (Timur Laut)
        drawPrism(442, 42, 0, 145, 148, 26, '#64748b', '#475569', '#334155', '#94a3b8');
        const ggCenter = iso(514, 116, 26);
        labelQueue.push({ cx: ggCenter.x, cy: ggCenter.y, line1: 'GEDUNG G', line2: 'UNIV DJUANDA', accent: '#cbd5e1', active: false });

        // Landmark: Lapangan Basket (Cekungan L Gedung 2)
        drawFlatQuad(118, 122, 0.5, 98, 68, '#15803d', '#86efac', 1.2);
        drawFlatQuad(128, 130, 0.7, 78, 52, '#9a3412', '#fed7aa', 1);
        const bskCenter = iso(167, 156, 0.8);
        ctx.save();
        ctx.beginPath();
        ctx.ellipse(bskCenter.x, bskCenter.y, 11, 5.5, 0, 0, Math.PI * 2);
        ctx.strokeStyle = '#fed7aa';
        ctx.lineWidth = 1;
        ctx.stroke();
        ctx.restore();
        drawPrism(126, 154, 0.8, 3, 4, 12, '#f8fafc', '#cbd5e1', '#94a3b8');
        drawPrism(205, 154, 0.8, 3, 4, 12, '#f8fafc', '#cbd5e1', '#94a3b8');

        // Landmark: Lapangan Tengah / Voli
        drawFlatQuad(236, 108, 0.5, 72, 82, '#16a34a', '#86efac', 1);
        drawFlatQuad(242, 128, 0.7, 60, 42, '#b45309', '#fde68a', 1);

        // Landmark: Lapangan Sepak Bola Hijau
        drawFlatQuad(102, 316, 0.5, 182, 78, '#15803d', '#bbf7d0', 1.5);
        for (let s = 0; s < 6; s++) {
            if (s % 2 === 0) {
                drawFlatQuad(104 + s * 30, 318, 0.6, 28, 74, 'rgba(34,197,94,0.25)');
            }
        }
        const fldCenter = iso(193, 355, 0.8);
        ctx.save();
        ctx.beginPath();
        ctx.ellipse(fldCenter.x, fldCenter.y, 16, 8, 0, 0, Math.PI * 2);
        ctx.strokeStyle = '#dcfce7';
        ctx.lineWidth = 1.2;
        ctx.stroke();
        ctx.restore();

        // Landmark: Kantin 1, 2, 3, 4 & Toilet & FILKOM
        drawPrism(42, 224, 0, 38, 32, 14, '#fb923c', '#ea580c', '#c2410c'); // Kantin 1
        drawPrism(96, 294, 0, 36, 22, 12, '#fb923c', '#ea580c', '#c2410c'); // Kantin 2
        drawPrism(446, 200, 0, 82, 32, 14, '#fb923c', '#ea580c', '#c2410c'); // Kantin 3
        drawPrism(426, 260, 0, 22, 120, 14, '#fdba74', '#f97316', '#ea580c'); // Kantin 4
        drawPrism(318, 412, 0, 100, 44, 14, '#84cc16', '#65a30d', '#4d7c0f'); // Toilet Selatan
        drawPrism(532, 245, 0, 56, 165, 24, '#64748b', '#475569', '#334155', '#94a3b8'); // FILKOM
        const filCenter = iso(560, 328, 24);
        labelQueue.push({ cx: filCenter.x, cy: filCenter.y, line1: 'FILKOM', line2: null, accent: '#cbd5e1', active: false });

        // Pohon Sekolah untuk Nuansa Hidup
        [[25, 25], [25, 175], [25, 360], [25, 510], [235, 35], [420, 25], [640, 200], [640, 510], [325, 565]].forEach(([tx, ty]) => {
            drawTree(tx, ty, 0.9);
        });

        // NPC Siswa mengisi lingkungan sekolah (koridor, lapangan, & kantin)
        drawCampusNpcsAndBalls(timeSec);

        // Render Semua 8 Gedung secara depth-sorted (Pass 1: 3D Geometry + Mini Avatars)
        const sorted = [...state.buildings].sort((a, b) => (a.iso_x + a.iso_y) - (b.iso_x + b.iso_y));
        const zPerFloor = 16;

        sorted.forEach((b) => {
            const count = state.live.building_counts?.[b.id] || 0;
            const totalH = Math.max(22, b.floors * zPerFloor + 6);
            const isSelected = state.hoveredTarget?.type === 'building' && state.hoveredTarget.id === b.id;
            const roofColor = isSelected ? shade(b.color, 20) : b.color;

            if (b.code === 'GD-2') {
                drawFlatQuad(b.iso_x + 8, b.iso_y + 8, 0.3, 62, b.iso_h, 'rgba(2,6,23,0.45)');
                const leftRes = drawPrism(b.iso_x, b.iso_y, 0, 62, b.iso_h, totalH, roofColor, shade(b.color, -35), shade(b.color, -18), '#e2e8f0');
                drawBuildingWindows(b.iso_x, b.iso_y, 62, b.iso_h, b.floors, zPerFloor, true);

                drawFlatQuad(b.iso_x + 8, b.iso_y + 8, 0.3, b.iso_w, 60, 'rgba(2,6,23,0.45)');
                const topRes = drawPrism(b.iso_x, b.iso_y, 0, b.iso_w, 60, totalH, roofColor, shade(b.color, -35), shade(b.color, -18), '#e2e8f0');
                drawBuildingWindows(b.iso_x, b.iso_y, b.iso_w, 60, b.floors, zPerFloor, true);
                drawBuildingWindows(b.iso_x, b.iso_y, b.iso_w, 60, b.floors, zPerFloor, false);

                drawPrism(b.iso_x + 22, b.iso_y + 18, totalH, 16, 12, 5, '#cbd5e1', '#94a3b8', '#64748b');

                state.hitRegions.push({ type: 'building', id: b.id, poly: leftRes.top });
                state.hitRegions.push({ type: 'building', id: b.id, poly: topRes.top });
            } else {
                drawFlatQuad(b.iso_x + 8, b.iso_y + 8, 0.3, b.iso_w, b.iso_h, 'rgba(2,6,23,0.45)');
                const res = drawPrism(b.iso_x, b.iso_y, 0, b.iso_w, b.iso_h, totalH, roofColor, shade(b.color, -35), shade(b.color, -18), '#e2e8f0');
                drawBuildingWindows(b.iso_x, b.iso_y, b.iso_w, b.iso_h, b.floors, zPerFloor, true);
                drawBuildingWindows(b.iso_x, b.iso_y, b.iso_w, b.iso_h, b.floors, zPerFloor, false);

                drawPrism(b.iso_x + b.iso_w * 0.25, b.iso_y + b.iso_h * 0.25, totalH, 12, 10, 4, '#cbd5e1', '#94a3b8', '#64748b');

                state.hitRegions.push({ type: 'building', id: b.id, poly: res.top });
            }

            const buildingAvatars = state.live.avatars.filter((a) => Number(a.building_id) === Number(b.id));
            buildingAvatars.slice(0, 3).forEach((av, idx) => {
                drawCharacter(
                    b.iso_x + 22 + idx * 24,
                    b.iso_y + (b.code === 'GD-2' ? 28 : b.iso_h * 0.5),
                    totalH,
                    av,
                    idx,
                    timeSec,
                    true
                );
            });

            const center = iso(
                b.iso_x + (b.code === 'GD-2' ? 88 : b.iso_w * 0.5),
                b.iso_y + (b.code === 'GD-2' ? 34 : b.iso_h * 0.5),
                totalH + (buildingAvatars.length > 0 ? 24 : 10)
            );
            labelQueue.push({
                cx: center.x,
                cy: center.y,
                line1: b.code.replace('GD-', 'GEDUNG '),
                line2: `${count} aktif • ${b.floors} Lt`,
                accent: count > 0 ? '#10b981' : '#94a3b8',
                active: isSelected || count > 0,
            });
        });

        // Pass 2: Render seluruh label gedung di lapisan paling atas tanpa bertumpuk
        drawOverlayLabels(labelQueue);
    }

    // ==================== PROPERTI FURNITURE ISOMETRIK RUANGAN ====================
    function drawRoomProps(room, timeSec) {
        const rx = room.iso_x;
        const ry = room.iso_y;
        const rw = room.iso_w;
        const rh = room.iso_h;
        const preset = room.props?.preset || 'classroom';
        const blink = Math.sin(timeSec * 5) > 0;

        // Wall AC Unit on back-right wall
        drawPrism(rx + rw - 24, ry + 2, 22, 18, 5, 6, '#f8fafc', '#cbd5e1', '#94a3b8');

        // Potted Plant corner
        const drawPlant = (px, py) => {
            drawPrism(px, py, 0, 7, 7, 6, '#b45309', '#92400e', '#78350f');
            drawPrism(px - 1, py - 1, 6, 9, 9, 8, '#22c55e', '#16a34a', '#15803d');
        };

        // Computer Desk helper
        const drawPcStation = (dx, dy, glowColor = '#38bdf8') => {
            // Desk
            drawPrism(dx, dy, 0, 22, 12, 9, '#d6a87c', '#b07d4f', '#8c5f37');
            // Monitor stand + screen
            drawPrism(dx + 6, dy + 2, 9, 10, 3, 7, '#1e293b', '#0f172a', glowColor);
            // Chair
            drawPrism(dx + 7, dy + 14, 0, 8, 7, 5, '#334155', '#1e293b', '#0f172a');
        };

        if (preset === 'computer_lab') {
            // Whiteboard on back-left wall
            drawPrism(rx + 2, ry + 14, 14, 2, 34, 14, '#f8fafc', '#e2e8f0', '#cbd5e1');
            // 2 rows of glowing PC benches
            for (let row = 0; row < 2; row++) {
                for (let col = 0; col < 2; col++) {
                    const px = rx + 18 + col * 36;
                    const py = ry + 18 + row * 28;
                    if (px + 24 < rx + rw && py + 22 < ry + rh) {
                        drawPcStation(px, py, blink ? '#38bdf8' : '#22d3ee');
                    }
                }
            }
            // Server rack
            drawPrism(rx + rw - 16, ry + 14, 0, 11, 11, 22, '#334155', '#1e293b', '#0f172a');
            drawFlatQuad(rx + rw - 13, ry + 18, 22.5, 4, 4, blink ? '#10b981' : '#38bdf8');
        } else if (preset === 'executive' || preset === 'office') {
            // Desks + PCs
            drawPcStation(rx + 18, ry + 18, '#60a5fa');
            if (rw > 110) {
                drawPcStation(rx + 56, ry + 18, '#38bdf8');
            }
            // Filing cabinet
            drawPrism(rx + 6, ry + rh - 22, 0, 14, 14, 18, '#94a3b8', '#64748b', '#475569');
            // Sofa for Kepala Sekolah / Lounge
            if (preset === 'executive' && rh > 75) {
                drawPrism(rx + rw - 44, ry + rh - 26, 0, 30, 14, 8, '#3b82f6', '#2563eb', '#1d4ed8');
                drawPrism(rx + rw - 40, ry + rh - 40, 0, 18, 10, 5, '#cbd5e1', '#94a3b8', '#64748b');
            }
            drawPlant(rx + rw - 14, ry + rh - 14);
        } else if (preset === 'library') {
            // Colorful Bookshelves
            for (let b = 0; b < 2; b++) {
                const bx = rx + 12 + b * 34;
                drawPrism(bx, ry + 10, 0, 24, 9, 22, '#92400e', '#78350f', '#451a03');
                drawPrism(bx + 2, ry + 11, 12, 18, 6, 4, '#ef4444', '#3b82f6', '#eab308');
            }
            // Reading Table
            drawPrism(rx + 22, ry + rh - 32, 0, 42, 18, 8, '#e5b887', '#c28f5c', '#9c6b3b');
            drawPlant(rx + rw - 14, ry + 14);
        } else if (preset === 'mushola') {
            // Prayer Rugs (Sajadah)
            for (let s = 0; s < 3; s++) {
                drawFlatQuad(rx + 16, ry + 16 + s * 20, 0.8, rw - 42, 14, '#059669', '#a7f3d0', 1);
            }
            // Mimbar
            drawPrism(rx + rw - 22, ry + 16, 0, 14, 18, 16, '#b45309', '#92400e', '#78350f');
        } else if (preset === 'aula') {
            // Stage Platform + Podium
            drawPrism(rx + 10, ry + 10, 0, rw - 24, 24, 7, '#7c3aed', '#6d28d9', '#5b21b6');
            drawPrism(rx + rw * 0.45, ry + 16, 7, 12, 10, 10, '#d6a87c', '#92400e', '#78350f');
            // Audience Chairs
            for (let r = 0; r < 2; r++) {
                for (let c = 0; c < 4; c++) {
                    drawPrism(rx + 16 + c * 22, ry + 48 + r * 20, 0, 10, 9, 6, '#38bdf8', '#0284c7', '#0369a1');
                }
            }
        } else if (preset === 'gym') {
            drawFlatQuad(rx + 14, ry + 16, 0.8, 34, 18, '#2563eb', '#93c5fd', 1);
            drawPrism(rx + 56, ry + 18, 0, 22, 12, 10, '#334155', '#1e293b', '#0f172a');
            drawPrism(rx + 20, ry + rh - 24, 0, 26, 10, 7, '#ef4444', '#dc2626', '#991b1b');
        } else if (preset === 'sewing_lab') {
            for (let col = 0; col < 2; col++) {
                drawPrism(rx + 14 + col * 36, ry + 20, 0, 24, 14, 9, '#e2e8f0', '#94a3b8', '#64748b');
                drawPrism(rx + 20 + col * 36, ry + 23, 9, 10, 6, 6, '#f8fafc', '#cbd5e1', '#475569');
            }
            drawPrism(rx + rw - 18, ry + 18, 0, 8, 8, 18, '#f43f5e', '#e11d48', '#be123c');
        } else if (preset === 'storage') {
            drawPrism(rx + 14, ry + 16, 0, 22, 18, 14, '#d97706', '#b45309', '#92400e');
            drawPrism(rx + 42, ry + 22, 0, 18, 16, 18, '#ca8a04', '#a16207', '#713f12');
        } else {
            // Default: Classroom (Whiteboard + Teacher Desk + Student Desks + Plant)
            drawPrism(rx + 2, ry + 14, 12, 2, 34, 14, '#f8fafc', '#e2e8f0', '#cbd5e1');
            // Teacher desk
            drawPrism(rx + 14, ry + 16, 0, 20, 12, 8, '#d6a87c', '#b07d4f', '#8c5f37');
            // Student desks grid
            const cols = rw > 120 ? 3 : 2;
            const rows = rh > 85 ? 2 : 2;
            for (let r = 0; r < rows; r++) {
                for (let c = 0; c < cols; c++) {
                    const dx = rx + 42 + c * 24;
                    const dy = ry + 16 + r * 26;
                    if (dx + 16 < rx + rw - 6 && dy + 16 < ry + rh - 6) {
                        drawPrism(dx, dy, 0, 14, 10, 7, '#eab308', '#ca8a04', '#a16207');
                        drawPrism(dx + 3, dy + 12, 0, 8, 6, 4, '#475569', '#334155', '#1e293b');
                    }
                }
            }
            drawPlant(rx + 8, ry + rh - 14);
        }
    }

    // ==================== RENDER DETAIL GEDUNG PER LANTAI ====================
    function renderBuildingFloor(timeSec) {
        const building = state.buildings.find((b) => Number(b.id) === Number(state.selectedBuildingId));
        if (!building) return;

        const roomLabels = [];
        const avatarLabels = [];

        // Base Floor Slab (0..440, 0..420)
        drawPrism(10, 10, -10, 420, 405, 10, '#1e293b', '#0f172a', '#020617', '#475569');
        drawFlatQuad(16, 16, 0.2, 408, 393, '#0f172a', 'rgba(71,85,105,0.4)', 1);

        const rooms = building.rooms
            .filter((r) => Number(r.floor) === Number(state.selectedFloor))
            .sort((a, b) => (a.iso_x + a.iso_y) - (b.iso_x + b.iso_y));

        const wallH = 34;

        // Pass 1: Gambar seluruh ruangan, dinding cutaway, properti, dan karakter
        rooms.forEach((room) => {
            const isSelected = Number(state.selectedRoomId) === Number(room.id) || (state.hoveredTarget?.type === 'room' && state.hoveredTarget.id === room.id);

            const floorQuad = drawFlatQuad(
                room.iso_x,
                room.iso_y,
                0.5,
                room.iso_w,
                room.iso_h,
                isSelected ? '#334155' : '#1e293b',
                isSelected ? '#facc15' : room.color,
                isSelected ? 2.4 : 1.8
            );

            drawFlatQuad(room.iso_x + 4, room.iso_y + 4, 0.6, room.iso_w - 8, room.iso_h - 8, 'rgba(241,245,249,0.06)');

            drawPrism(room.iso_x, room.iso_y, 0.5, 4, room.iso_h, wallH, '#cbd5e1', '#94a3b8', '#64748b');
            drawPrism(room.iso_x, room.iso_y, 0.5, room.iso_w, 4, wallH, '#e2e8f0', '#94a3b8', '#64748b');

            drawPrism(room.iso_x, room.iso_y, wallH, 4, room.iso_h, 3, room.color, shade(room.color, -25), shade(room.color, -15), null);
            drawPrism(room.iso_x, room.iso_y, wallH, room.iso_w, 4, 3, room.color, shade(room.color, -25), shade(room.color, -15), null);

            drawRoomProps(room, timeSec);
            drawRoomStudentNpcs(room, timeSec);

            state.hitRegions.push({ type: 'room', id: room.id, poly: floorQuad });

            const roomAvatars = state.live.avatars.filter(
                (a) => Number(a.room_id) === Number(room.id)
            );

            roomAvatars.forEach((av, idx) => {
                const offsetX = roomAvatars.length > 1 ? (idx % 2 === 0 ? -16 : 16) : 0;
                const offsetY = Math.floor(idx / 2) * 18;
                const hit = drawCharacter(
                    room.iso_x + room.iso_w * 0.55 + offsetX,
                    room.iso_y + room.iso_h * 0.6 + offsetY,
                    1,
                    av,
                    idx,
                    timeSec,
                    false,
                    avatarLabels
                );
                state.hitRegions.push({ type: 'avatar', id: av.activity_id, circle: hit, data: av });
            });

            // Kumpulkan label ruangan untuk dirender di Pass 2 agar TIDAK PERNAH tertutup dinding ruangan di depannya
            const tagPos = iso(room.iso_x + room.iso_w * 0.5, room.iso_y + room.iso_h * 0.82, 2);
            roomLabels.push({
                cx: tagPos.x,
                cy: tagPos.y,
                line1: `${room.code} • ${truncate(room.name, 16)}`,
                line2: null,
                accent: room.color,
                active: isSelected,
            });
        });

        // Pass 2: Gambar semua nama ruangan & bubble status avatar paling atas dengan anti-overlap
        drawOverlayLabels([...roomLabels, ...avatarLabels]);
    }

    function pointInPoly(px, py, poly) {
        let inside = false;
        for (let i = 0, j = poly.length - 1; i < poly.length; j = i++) {
            const xi = poly[i].x;
            const yi = poly[i].y;
            const xj = poly[j].x;
            const yj = poly[j].y;
            const intersect = yi > py !== yj > py && px < ((xj - xi) * (py - yi)) / (yj - yi + 1e-9) + xi;
            if (intersect) inside = !inside;
        }
        return inside;
    }

    function findHitAt(mx, my) {
        for (let i = state.hitRegions.length - 1; i >= 0; i--) {
            const region = state.hitRegions[i];
            if (region.circle) {
                const dx = mx - region.circle.cx;
                const dy = my - region.circle.cy;
                if (dx * dx + dy * dy <= region.circle.r * region.circle.r) {
                    return region;
                }
            } else if (region.poly && pointInPoly(mx, my, region.poly)) {
                return region;
            }
        }
        return null;
    }

    function resizeCanvas() {
        const dpr = window.devicePixelRatio || 1;
        const w = canvas.clientWidth || 960;
        const h = canvas.clientHeight || 540;
        if (canvas.width !== Math.floor(w * dpr) || canvas.height !== Math.floor(h * dpr)) {
            canvas.width = Math.floor(w * dpr);
            canvas.height = Math.floor(h * dpr);
        }
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }

    function renderFrame(nowMs) {
        if (state.destroyed) return;
        resizeCanvas();
        const w = canvas.clientWidth || 960;
        const h = canvas.clientHeight || 540;

        // Background gradient
        const grad = ctx.createRadialGradient(w * 0.5, h * 0.25, 30, w * 0.5, h * 0.5, Math.max(w, h) * 0.75);
        grad.addColorStop(0, '#1e293b');
        grad.addColorStop(1, '#090d16');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, w, h);

        state.hitRegions = [];
        const timeSec = nowMs * 0.001;

        if (state.viewMode === 'campus') {
            renderSchoolOverview(timeSec);
        } else {
            renderBuildingFloor(timeSec);
        }

        state.animFrameId = requestAnimationFrame(renderFrame);
    }

    // Pointer / Touch handlers (pan, zoom, click)
    canvas.addEventListener('pointerdown', (e) => {
        state.dragging = true;
        state.dragMoved = false;
        state.lastPointerX = e.clientX;
        state.lastPointerY = e.clientY;
    });

    window.addEventListener('pointermove', (e) => {
        if (!state.dragging) return;
        const dx = e.clientX - state.lastPointerX;
        const dy = e.clientY - state.lastPointerY;
        if (Math.abs(dx) > 3 || Math.abs(dy) > 3) {
            state.dragMoved = true;
        }
        if (state.dragMoved) {
            state.panX += dx;
            state.panY += dy;
            state.lastPointerX = e.clientX;
            state.lastPointerY = e.clientY;
        }
    });

    window.addEventListener('pointerup', () => {
        state.dragging = false;
    });

    canvas.addEventListener('mousemove', (e) => {
        if (state.dragging) return;
        const rect = canvas.getBoundingClientRect();
        const hit = findHitAt(e.clientX - rect.left, e.clientY - rect.top);
        state.hoveredTarget = hit;
        canvas.style.cursor = hit ? 'pointer' : 'grab';
    });

    canvas.addEventListener('click', (e) => {
        if (state.dragMoved) return;
        const rect = canvas.getBoundingClientRect();
        const hit = findHitAt(e.clientX - rect.left, e.clientY - rect.top);
        if (!hit) return;

        if (hit.type === 'building') {
            onSelectBuilding(hit.id);
        } else if (hit.type === 'room') {
            state.selectedRoomId = hit.id;
            state.selectedAvatarId = null;
            onSelectRoom(hit.id);
        } else if (hit.type === 'avatar') {
            state.selectedAvatarId = hit.id;
            state.selectedRoomId = null;
            onSelectAvatar(hit.data);
        }
    });

    canvas.addEventListener('wheel', (e) => {
        e.preventDefault();
        const factor = e.deltaY < 0 ? 1.1 : 0.9;
        state.zoom = Math.min(2.4, Math.max(0.65, state.zoom * factor));
    }, { passive: false });

    state.animFrameId = requestAnimationFrame(renderFrame);

    return {
        setState(patch) {
            Object.assign(state, patch);
        },
        resetView() {
            state.zoom = 1;
            state.panX = 0;
            state.panY = 0;
        },
        zoomBy(factor) {
            state.zoom = Math.min(2.4, Math.max(0.65, state.zoom * factor));
        },
        destroy() {
            state.destroyed = true;
            if (state.animFrameId) cancelAnimationFrame(state.animFrameId);
        },
    };
}
