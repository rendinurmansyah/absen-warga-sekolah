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
        if (!hex || !hex.startsWith('#')) return '#cbd5e1';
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

    function drawQuadPoints(pts, fill, stroke = null, lineWidth = 1) {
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

    function drawFlatQuad(x, y, z, w, h, fill, stroke = null, lineWidth = 1) {
        const pts = [iso(x, y, z), iso(x + w, y, z), iso(x + w, y + h, z), iso(x, y + h, z)];
        return drawQuadPoints(pts, fill, stroke, lineWidth);
    }

    function drawPrism(x, y, z, w, h, dz, topColor, leftColor, rightColor, strokeColor = 'rgba(71, 56, 40, 0.25)') {
        const top = [iso(x, y, z + dz), iso(x + w, y, z + dz), iso(x + w, y + h, z + dz), iso(x, y + h, z + dz)];
        const left = [iso(x, y + h, z), iso(x + w, y + h, z), iso(x + w, y + h, z + dz), iso(x, y + h, z + dz)];
        const right = [iso(x + w, y, z), iso(x + w, y + h, z), iso(x + w, y + h, z + dz), iso(x + w, y, z + dz)];

        drawQuadPoints(left, leftColor, strokeColor, 0.8);
        drawQuadPoints(right, rightColor, strokeColor, 0.8);
        drawQuadPoints(top, topColor, strokeColor, 0.8);

        return { top, left, right };
    }

    // Partisi Kaca Arsitektural Berbingkai Hitam (gaya interior referensi)
    function drawGlassWall(x1, y1, x2, y2, zBase, wallH, accent = null, hasDoorGap = false) {
        const drawSegment = (ax, ay, bx, by, isTransomOnly = false) => {
            const z0 = isTransomOnly ? zBase + wallH - 7 : zBase;
            const b1 = iso(ax, ay, z0);
            const b2 = iso(bx, by, z0);
            const t2 = iso(bx, by, zBase + wallH);
            const t1 = iso(ax, ay, zBase + wallH);

            drawQuadPoints([b1, b2, t2, t1], 'rgba(176, 209, 226, 0.2)', '#272e38', 1.25);

            if (!isTransomOnly) {
                ctx.save();
                polyPath([b1, b2, t2, t1]);
                ctx.clip();
                ctx.strokeStyle = 'rgba(255, 255, 255, 0.35)';
                ctx.lineWidth = 4;
                ctx.beginPath();
                ctx.moveTo(b1.x + (b2.x - b1.x) * 0.25, t1.y);
                ctx.lineTo(b1.x + (b2.x - b1.x) * 0.55, b2.y);
                ctx.stroke();
                ctx.restore();

                const midB = iso((ax + bx) * 0.5, (ay + by) * 0.5, zBase);
                const midT = iso((ax + bx) * 0.5, (ay + by) * 0.5, zBase + wallH);
                ctx.strokeStyle = 'rgba(39, 46, 56, 0.65)';
                ctx.lineWidth = 0.9;
                ctx.beginPath();
                ctx.moveTo(midB.x, midB.y);
                ctx.lineTo(midT.x, midT.y);
                ctx.stroke();
            }

            if (accent) {
                const topRail1 = iso(ax, ay, zBase + wallH + 2);
                const topRail2 = iso(bx, by, zBase + wallH + 2);
                drawQuadPoints([t1, t2, topRail2, topRail1], accent, '#272e38', 0.6);
            }
        };

        if (!hasDoorGap) {
            drawSegment(x1, y1, x2, y2, false);
            return;
        }

        const mx1 = x1 + (x2 - x1) * 0.34;
        const my1 = y1 + (y2 - y1) * 0.34;
        const mx2 = x1 + (x2 - x1) * 0.66;
        const my2 = y1 + (y2 - y1) * 0.66;
        drawSegment(x1, y1, mx1, my1, false);
        drawSegment(mx1, my1, mx2, my2, true);
        drawSegment(mx2, my2, x2, y2, false);
    }

    // Lantai Parket Kayu Herringbone Isometrik
    function drawHerringboneFloorQuad(x, y, z, w, h) {
        const floorPoly = drawFlatQuad(x, y, z, w, h, '#dfbd90', '#9f794d', 1.1);
        ctx.save();
        polyPath(floorPoly);
        ctx.clip();

        ctx.strokeStyle = 'rgba(154, 108, 60, 0.22)';
        ctx.lineWidth = 0.8;
        const step = 18;
        for (let gy = y; gy < y + h + step; gy += step) {
            for (let gx = x; gx < x + w + step; gx += step) {
                const pA = iso(gx, gy, z);
                const pB = iso(gx + step * 0.5, gy + step, z);
                const pC = iso(gx + step, gy, z);
                ctx.beginPath();
                ctx.moveTo(pA.x, pA.y);
                ctx.lineTo(pB.x, pB.y);
                ctx.lineTo(pC.x, pC.y);
                ctx.stroke();
            }
        }
        ctx.restore();
        return floorPoly;
    }

    // Pohon Arsitektural Bulat dalam Planter (gaya referensi)
    function drawSculpturalTree(x, y, z = 0, scaleFactor = 1, tiered = false) {
        const pos = iso(x, y, z);
        const s = scaleFactor;

        ctx.save();
        ctx.beginPath();
        ctx.ellipse(pos.x + 2 * s, pos.y + 1.5 * s, (tiered ? 15 : 8) * s, (tiered ? 6.5 : 3.6) * s, 0, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(72, 54, 34, 0.18)';
        ctx.fill();
        ctx.restore();

        if (tiered) {
            const drawCyl = (rx, ry, hPx, topC, sideC) => {
                const ty = pos.y - hPx;
                ctx.fillStyle = sideC;
                ctx.beginPath();
                ctx.ellipse(pos.x, pos.y, rx, ry, 0, 0, Math.PI);
                ctx.lineTo(pos.x - rx, ty);
                ctx.ellipse(pos.x, ty, rx, ry, 0, Math.PI, Math.PI * 2);
                ctx.lineTo(pos.x + rx, pos.y);
                ctx.closePath();
                ctx.fill();

                ctx.beginPath();
                ctx.ellipse(pos.x, ty, rx, ry, 0, 0, Math.PI * 2);
                ctx.fillStyle = topC;
                ctx.fill();
            };

            drawCyl(14 * s, 5.5 * s, 3.5 * s, '#b48b5e', '#86623b');
            drawCyl(10.5 * s, 4 * s, 7.5 * s, '#f3efe8', '#dcd4c8');

            ctx.strokeStyle = '#6f4a27';
            ctx.lineWidth = 3 * s;
            ctx.beginPath();
            ctx.moveTo(pos.x, pos.y - 7.5 * s);
            ctx.lineTo(pos.x, pos.y - 20 * s);
            ctx.stroke();
        } else {
            ctx.fillStyle = '#332d27';
            ctx.beginPath();
            ctx.ellipse(pos.x, pos.y - 1 * s, 4 * s, 1.8 * s, 0, 0, Math.PI * 2);
            ctx.fill();
            ctx.fillRect(pos.x - 3.5 * s, pos.y - 6.5 * s, 7 * s, 5.5 * s);
            ctx.beginPath();
            ctx.ellipse(pos.x, pos.y - 6.5 * s, 3.8 * s, 1.6 * s, 0, 0, Math.PI * 2);
            ctx.fillStyle = '#5c4028';
            ctx.fill();

            ctx.strokeStyle = '#6f4a27';
            ctx.lineWidth = 1.9 * s;
            ctx.beginPath();
            ctx.moveTo(pos.x, pos.y - 6.5 * s);
            ctx.lineTo(pos.x, pos.y - 15 * s);
            ctx.stroke();
        }

        const crownY = pos.y - (tiered ? 23 : 16) * s;
        [
            { dx: -4.2 * s, dy: 1 * s, r: 5.5 * s, hi: '#8cad66', lo: '#5a7a3a' },
            { dx: 4.4 * s, dy: 1.5 * s, r: 5.2 * s, hi: '#84a55f', lo: '#537334' },
            { dx: 0, dy: -4 * s, r: 6.8 * s, hi: '#9ac074', lo: '#648543' },
        ].forEach((p) => {
            const g = ctx.createRadialGradient(
                pos.x + p.dx - p.r * 0.25,
                crownY + p.dy - p.r * 0.3,
                1,
                pos.x + p.dx,
                crownY + p.dy,
                p.r
            );
            g.addColorStop(0, p.hi);
            g.addColorStop(1, p.lo);
            ctx.beginPath();
            ctx.arc(pos.x + p.dx, crownY + p.dy, p.r, 0, Math.PI * 2);
            ctx.fillStyle = g;
            ctx.fill();
        });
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
                    drawQuadPoints([p1, p2, p3, p4], '#a7cce2', '#28303b', 0.7);
                } else if (!isLeftFace && offset + 12 < h) {
                    const p1 = iso(x + w + 0.3, y + offset, zBase);
                    const p2 = iso(x + w + 0.3, y + offset + 12, zBase);
                    const p3 = iso(x + w + 0.3, y + offset + 12, zBase + 7);
                    const p4 = iso(x + w + 0.3, y + offset, zBase + 7);
                    drawQuadPoints([p1, p2, p3, p4], '#8eb8d1', '#28303b', 0.7);
                }
            }
        }
    }

    function measurePillLabel(line1, line2 = null, extraLines = []) {
        ctx.save();
        ctx.font = '700 10px "Plus Jakarta Sans", sans-serif';
        const w1 = ctx.measureText(line1).width;
        ctx.font = '600 9px "Plus Jakarta Sans", sans-serif';
        const w2 = line2 ? ctx.measureText(line2).width : 0;
        let maxExtra = 0;
        if (Array.isArray(extraLines) && extraLines.length > 0) {
            ctx.font = '600 8.5px "Plus Jakarta Sans", sans-serif';
            extraLines.forEach((txt) => {
                maxExtra = Math.max(maxExtra, ctx.measureText(txt).width);
            });
        }
        ctx.restore();
        const extraH = Array.isArray(extraLines) && extraLines.length > 0 ? extraLines.length * 11 + 5 : 0;
        return {
            boxW: Math.max(w1, w2, maxExtra) + 26,
            boxH: (line2 ? 32 : 21) + extraH,
        };
    }

    function drawPillLabel(cx, cy, line1, line2 = null, accent = '#10b981', active = false, extraLines = []) {
        ctx.save();
        const { boxW, boxH } = measurePillLabel(line1, line2, extraLines);
        const rx = cx - boxW / 2;
        const ry = cy - boxH / 2;

        ctx.shadowColor = 'rgba(42, 32, 20, 0.16)';
        ctx.shadowBlur = 9;
        ctx.shadowOffsetY = 3;

        ctx.fillStyle = active ? '#ffffff' : 'rgba(255, 255, 255, 0.96)';
        ctx.strokeStyle = active ? accent : 'rgba(203, 194, 181, 0.9)';
        ctx.lineWidth = active ? 1.8 : 1;
        ctx.beginPath();
        ctx.roundRect(rx, ry, boxW, boxH, 9);
        ctx.fill();

        ctx.shadowColor = 'transparent';
        ctx.stroke();

        // Pointer triangle
        ctx.fillStyle = active ? '#ffffff' : 'rgba(255, 255, 255, 0.96)';
        ctx.beginPath();
        ctx.moveTo(cx - 4, ry + boxH - 0.5);
        ctx.lineTo(cx + 4, ry + boxH - 0.5);
        ctx.lineTo(cx, ry + boxH + 4.5);
        ctx.closePath();
        ctx.fill();

        // Status indicator dot
        ctx.fillStyle = accent;
        ctx.beginPath();
        ctx.arc(rx + 9, ry + (line2 ? 10 : boxH * 0.5), 3.2, 0, Math.PI * 2);
        ctx.fill();

        ctx.textAlign = 'left';
        ctx.fillStyle = '#1e293b';
        ctx.font = '700 10px "Plus Jakarta Sans", sans-serif';
        ctx.fillText(line1, rx + 16, ry + (line2 ? 13 : 14));

        if (line2) {
            ctx.fillStyle = '#64748b';
            ctx.font = '600 9px "Plus Jakarta Sans", sans-serif';
            ctx.fillText(line2, rx + 16, ry + 25);
        }

        if (Array.isArray(extraLines) && extraLines.length > 0) {
            const listTop = ry + (line2 ? 30 : 20);
            ctx.strokeStyle = 'rgba(203, 194, 181, 0.65)';
            ctx.lineWidth = 0.8;
            ctx.beginPath();
            ctx.moveTo(rx + 8, listTop);
            ctx.lineTo(rx + boxW - 8, listTop);
            ctx.stroke();

            ctx.font = '600 8.5px "Plus Jakarta Sans", sans-serif';
            ctx.fillStyle = '#334155';
            extraLines.forEach((txt, i) => {
                ctx.fillText(txt, rx + 10, listTop + 10 + i * 11);
            });
        }
        ctx.restore();
    }

    function drawOverlayLabels(labels) {
        const placed = [];
        labels.forEach((lbl) => {
            const extraLines = Array.isArray(lbl.extraLines) ? lbl.extraLines : [];
            const { boxW, boxH } = measurePillLabel(lbl.line1, lbl.line2, extraLines);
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
                ctx.strokeStyle = 'rgba(120, 113, 108, 0.45)';
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.moveTo(anchorX, anchorY);
                ctx.lineTo(cx, cy);
                ctx.stroke();
                ctx.fillStyle = lbl.accent || '#64748b';
                ctx.beginPath();
                ctx.arc(anchorX, anchorY, 2.5, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();
            }

            placed.push({ cx, cy, boxW, boxH });
            drawPillLabel(cx, cy, lbl.line1, lbl.line2, lbl.accent, lbl.active, extraLines);
        });
    }

    function gpsColor(status) {
        if (status === 'valid') return '#10b981';
        if (status === 'weak_signal') return '#f59e0b';
        if (status === 'out_of_range') return '#ef4444';
        return '#64748b';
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
        { type: 'walk', x1: 235, y1: 55, x2: 235, y2: 210, speed: 0.22, phase: 0.2, hair: '#1e293b', bottom: '#475569', pack: '#2563eb' },
        { type: 'walk', x1: 295, y1: 210, x2: 295, y2: 65, speed: 0.19, phase: 1.5, hair: '#451a03', bottom: '#1e3a8a', pack: '#dc2626' },
        { type: 'walk', x1: 255, y1: 225, x2: 255, y2: 395, speed: 0.24, phase: 2.3, hair: '#0f172a', bottom: '#475569', pack: '#059669' },
        { type: 'walk', x1: 285, y1: 410, x2: 285, y2: 560, speed: 0.2, phase: 0.9, hair: '#78350f', bottom: '#1e3a8a', pack: '#f59e0b' },
        { type: 'walk', x1: 55, y1: 208, x2: 230, y2: 208, speed: 0.21, phase: 1.1, hair: '#1e293b', bottom: '#475569', pack: '#3b82f6' },
        { type: 'walk', x1: 240, y1: 212, x2: 430, y2: 212, speed: 0.18, phase: 2.8, hair: '#0f172a', bottom: '#1e3a8a', pack: '#8b5cf6' },
        { type: 'walk', x1: 430, y1: 206, x2: 590, y2: 206, speed: 0.23, phase: 0.5, hair: '#451a03', bottom: '#475569', pack: '#10b981' },
        { type: 'walk', x1: 60, y1: 406, x2: 290, y2: 406, speed: 0.2, phase: 3.1, hair: '#1e293b', bottom: '#1e3a8a', pack: '#ec4899' },
        { type: 'walk', x1: 310, y1: 408, x2: 530, y2: 408, speed: 0.17, phase: 1.8, hair: '#78350f', bottom: '#475569', pack: '#0ea5e9' },
        { type: 'walk', x1: 440, y1: 260, x2: 440, y2: 405, speed: 0.21, phase: 2.2, hair: '#0f172a', bottom: '#1e3a8a', pack: '#eab308' },
        { type: 'walk', x1: 140, y1: 142, x2: 192, y2: 168, speed: 0.55, phase: 0.4, hair: '#1e293b', bottom: '#1e3a8a', sport: true },
        { type: 'walk', x1: 190, y1: 140, x2: 145, y2: 168, speed: 0.52, phase: 1.9, hair: '#451a03', bottom: '#475569', sport: true },
        { type: 'walk', x1: 155, y1: 136, x2: 185, y2: 155, speed: 0.48, phase: 3.0, hair: '#0f172a', bottom: '#1e3a8a', sport: true },
        { type: 'walk', x1: 165, y1: 170, x2: 165, y2: 142, speed: 0.5, phase: 2.5, hair: '#78350f', bottom: '#475569', sport: true },
        { type: 'walk', x1: 248, y1: 138, x2: 268, y2: 162, speed: 0.42, phase: 0.8, hair: '#1e293b', bottom: '#1e3a8a', sport: true },
        { type: 'walk', x1: 294, y1: 160, x2: 274, y2: 138, speed: 0.45, phase: 2.1, hair: '#451a03', bottom: '#475569', sport: true },
        { type: 'walk', x1: 118, y1: 332, x2: 178, y2: 378, speed: 0.58, phase: 0.3, hair: '#0f172a', bottom: '#1e3a8a', sport: true },
        { type: 'walk', x1: 175, y1: 376, x2: 122, y2: 335, speed: 0.54, phase: 1.7, hair: '#1e293b', bottom: '#475569', sport: true },
        { type: 'walk', x1: 195, y1: 330, x2: 258, y2: 378, speed: 0.6, phase: 2.9, hair: '#451a03', bottom: '#1e3a8a', sport: true },
        { type: 'walk', x1: 256, y1: 372, x2: 202, y2: 334, speed: 0.5, phase: 0.9, hair: '#78350f', bottom: '#475569', sport: true },
        { type: 'walk', x1: 112, y1: 355, x2: 126, y2: 355, speed: 0.35, phase: 1.2, hair: '#0f172a', bottom: '#0f172a', sport: true },
        { type: 'walk', x1: 266, y1: 355, x2: 276, y2: 355, speed: 0.35, phase: 2.4, hair: '#1e293b', bottom: '#0f172a', sport: true },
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

        // Soft warm shadow
        ctx.save();
        ctx.beginPath();
        ctx.ellipse(pos.x, pos.y + 1, 5.5 * scale, 2.8 * scale, 0, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(62, 46, 28, 0.24)';
        ctx.fill();
        ctx.restore();

        // Legs
        ctx.fillStyle = npc.bottom || '#334155';
        ctx.fillRect(pos.x - 3.2 * scale, pos.y - 6.5 * scale + stride * 1.5, 2.6 * scale, 6.5 * scale);
        ctx.fillRect(pos.x + 0.6 * scale, pos.y - 6.5 * scale - stride * 1.5, 2.6 * scale, 6.5 * scale);

        // Backpack
        if (npc.pack) {
            ctx.fillStyle = npc.pack;
            ctx.fillRect(pos.x - 6.2 * scale, pos.y - 14.5 * scale + bob, 2.5 * scale, 7 * scale);
        }

        // Torso
        ctx.beginPath();
        ctx.roundRect(pos.x - 5 * scale, pos.y - 16 * scale + bob, 10 * scale, 10 * scale, 2.8 * scale);
        ctx.fillStyle = npc.sport ? '#0284c7' : '#ffffff';
        ctx.fill();
        ctx.strokeStyle = npc.sport ? '#0369a1' : '#cbd5e1';
        ctx.lineWidth = 0.9;
        ctx.stroke();

        // Animated Arms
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

        if (activity === 'write' && Math.sin(timeSec * 1.1 + phase) > 0.82) {
            ctx.fillStyle = '#f59e0b';
            ctx.beginPath();
            ctx.arc(pos.x + 6 * scale, headY - 6 * scale, 2.6 * scale, 0, Math.PI * 2);
            ctx.fill();
        } else if (activity === 'speak' && Math.sin(timeSec * 3 + phase) > 0) {
            ctx.strokeStyle = '#0284c7';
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

        const bx = 167 + Math.sin(timeSec * 1.8) * 18;
        const by = 156 + Math.cos(timeSec * 1.4) * 10;
        const bz = Math.abs(Math.sin(timeSec * 4.2)) * 8 + 1;
        const bPos = iso(bx, by, bz);
        ctx.beginPath();
        ctx.arc(bPos.x, bPos.y, 2.6, 0, Math.PI * 2);
        ctx.fillStyle = '#ea580c';
        ctx.fill();

        const sx = 190 + Math.sin(timeSec * 1.5) * 48;
        const sy = 355 + Math.cos(timeSec * 2.1) * 18;
        const sPos = iso(sx, sy, 1);
        ctx.beginPath();
        ctx.arc(sPos.x, sPos.y, 2.8, 0, Math.PI * 2);
        ctx.fillStyle = '#ffffff';
        ctx.fill();
        ctx.strokeStyle = '#334155';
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
            const lt = (Math.sin(timeSec * 0.65 + room.id) + 1) * 0.5;
            drawStudentNpc(rx + 28 + lt * Math.max(15, rw - 52), ry + rh - 16, 1, { ...palette[2], activity: 'walk', phase: room.id }, timeSec, true, 0.72);
        } else if (preset === 'library') {
            drawStudentNpc(rx + 30, ry + rh - 18, 2, { ...palette[0], activity: 'read', phase: 0.5 }, timeSec, false, 0.72);
            drawStudentNpc(rx + 50, ry + rh - 18, 2, { ...palette[1], activity: 'read', phase: 1.7 }, timeSec, false, 0.72);
            const bt = (Math.sin(timeSec * 0.7 + room.id) + 1) * 0.5;
            drawStudentNpc(rx + 16 + bt * 50, ry + 26, 1, { ...palette[3], activity: 'walk', phase: 2.1 }, timeSec, true, 0.72);
        } else if (preset === 'mushola') {
            drawStudentNpc(rx + 34, ry + 26, 1, { ...palette[0], activity: 'pray', phase: 0.4 }, timeSec, false, 0.7);
            drawStudentNpc(rx + 34, ry + 46, 1, { ...palette[2], activity: 'pray', phase: 1.2 }, timeSec, false, 0.7);
        } else if (preset === 'aula') {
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
        const isSelected = Number(state.selectedAvatarId) === Number(avatar.activity_id);

        if (isSelected && !compact) {
            ctx.save();
            ctx.beginPath();
            ctx.ellipse(pos.x, pos.y + 2, 22 + pulse * 6, 11 + pulse * 3, 0, 0, Math.PI * 2);
            ctx.fillStyle = 'rgba(37, 99, 235, 0.14)';
            ctx.fill();
            ctx.strokeStyle = '#2563eb';
            ctx.lineWidth = 2.4;
            ctx.stroke();
            ctx.restore();
        }

        ctx.save();
        ctx.beginPath();
        ctx.ellipse(pos.x, pos.y + 2, (compact ? 9 : 14) + pulse * 5, (compact ? 5 : 7) + pulse * 2.5, 0, 0, Math.PI * 2);
        ctx.strokeStyle = color;
        ctx.globalAlpha = 0.65 - pulse * 0.4;
        ctx.lineWidth = 2;
        ctx.stroke();
        ctx.restore();

        ctx.save();
        ctx.beginPath();
        ctx.ellipse(pos.x, pos.y + 1, compact ? 6 : 9, compact ? 3 : 4.5, 0, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(62, 46, 28, 0.25)';
        ctx.fill();
        ctx.restore();

        const scale = compact ? 0.72 : 1;
        const bodyColor = avatar.role === 'kepsek'
            ? '#0f766e'
            : (avatar.role === 'kurikulum'
                ? '#7c3aed'
                : (avatar.role === 'staff' || avatar.role === 'petugas'
                    ? '#4f46e5'
                    : (avatar.role === 'admin' ? '#d97706' : '#0284c7')));
        const darkBody = avatar.role === 'kepsek'
            ? '#115e59'
            : (avatar.role === 'kurikulum'
                ? '#5b21b6'
                : (avatar.role === 'staff' || avatar.role === 'petugas'
                    ? '#3730a3'
                    : (avatar.role === 'admin' ? '#b45309' : '#0369a1')));

        ctx.fillStyle = '#1e293b';
        ctx.fillRect(pos.x - 4 * scale, pos.y - 7 * scale + bob * 0.3, 3 * scale, 7 * scale);
        ctx.fillRect(pos.x + 1 * scale, pos.y - 7 * scale - bob * 0.3, 3 * scale, 7 * scale);

        ctx.beginPath();
        ctx.roundRect(pos.x - 7 * scale, pos.y - 20 * scale + bob, 14 * scale, 14 * scale, 4 * scale);
        ctx.fillStyle = bodyColor;
        ctx.fill();
        ctx.strokeStyle = darkBody;
        ctx.lineWidth = 1.1;
        ctx.stroke();

        const headR = 9.5 * scale;
        const headY = pos.y - 29 * scale + bob;
        ctx.save();
        ctx.beginPath();
        ctx.arc(pos.x, headY, headR + 1.8, 0, Math.PI * 2);
        ctx.fillStyle = '#ffffff';
        ctx.fill();

        ctx.beginPath();
        ctx.arc(pos.x, headY, headR + 0.5, 0, Math.PI * 2);
        ctx.strokeStyle = color;
        ctx.lineWidth = 2;
        ctx.stroke();

        ctx.beginPath();
        ctx.arc(pos.x, headY, headR, 0, Math.PI * 2);
        ctx.clip();

        const img = getImage(avatar.avatar_url);
        if (img && img.complete && img.naturalWidth > 0) {
            ctx.drawImage(img, pos.x - headR, headY - headR, headR * 2, headR * 2);
        } else {
            ctx.fillStyle = '#334155';
            ctx.fillRect(pos.x - headR, headY - headR, headR * 2, headR * 2);
        }
        ctx.restore();

        if (!compact) {
            const label = `${truncate(avatar.name, 13)} • ${formatTimer(avatar.entered_at_iso)}`;
            if (bubbleQueue) {
                bubbleQueue.push({
                    cx: pos.x,
                    cy: headY - 25,
                    line1: label,
                    line2: truncate(avatar.activity_note, 20),
                    accent: color,
                    active: state.selectedAvatarId === avatar.activity_id,
                });
            } else {
                drawPillLabel(pos.x, headY - 25, label, truncate(avatar.activity_note, 20), color, state.selectedAvatarId === avatar.activity_id);
            }
        }

        return { cx: pos.x, cy: headY, r: compact ? 14 : 22 };
    }

    // ==================== RENDER OVERVIEW SEKOLAH (TATA LETAK PERSIS DENAH, GAYA DIORAMA) ====================
    function renderSchoolOverview(timeSec) {
        const labelQueue = [];

        // Soft studio shadow under campus slab
        drawFlatQuad(10, 12, -11, 686, 666, 'rgba(68, 52, 34, 0.13)');

        // Landasan Sekolah (0..680, 0..660) - Warm Travertine & Oak Wood Edge Trim
        drawPrism(0, 0, -10, 680, 660, 10, '#ebe5db', '#b58d60', '#967047', 'rgba(92, 69, 43, 0.32)');
        drawFlatQuad(14, 14, 0.2, 652, 632, '#e3dcd0', 'rgba(148, 128, 106, 0.45)', 1);

        // Jalan & Jalur Penghubung Sekolah - Warm Cream Stone Pathways
        drawFlatQuad(218, 25, 0.4, 102, 575, '#f5f0e6', '#d6cdc0', 0.8); // Koridor tengah vertikal
        drawFlatQuad(35, 198, 0.4, 595, 24, '#f5f0e6', '#d6cdc0', 0.8);  // Koridor tengah horizontal
        drawFlatQuad(35, 398, 0.4, 540, 20, '#f5f0e6', '#d6cdc0', 0.8);  // Koridor selatan lapangan bola

        // Landmark: GEDUNG G UNIV DJUANDA (Timur Laut)
        drawPrism(442, 42, 0, 145, 148, 26, '#f7f3eb', '#e0d8cb', '#cdc3b3', '#94a3b8');
        drawBuildingWindows(442, 42, 145, 148, 2, 12, true);
        const ggCenter = iso(514, 116, 26);
        labelQueue.push({ cx: ggCenter.x, cy: ggCenter.y, line1: 'GEDUNG G', line2: 'UNIV DJUANDA', accent: '#64748b', active: false });

        // Landmark: Lapangan Basket (Cekungan L Gedung 2)
        drawFlatQuad(118, 122, 0.5, 98, 68, '#95bc76', '#6e9453', 1.2);
        drawFlatQuad(128, 130, 0.7, 78, 52, '#c87346', '#f5e1cf', 1);
        const bskCenter = iso(167, 156, 0.8);
        ctx.save();
        ctx.beginPath();
        ctx.ellipse(bskCenter.x, bskCenter.y, 11, 5.5, 0, 0, Math.PI * 2);
        ctx.strokeStyle = '#f5e1cf';
        ctx.lineWidth = 1;
        ctx.stroke();
        ctx.restore();
        drawPrism(126, 154, 0.8, 3, 4, 12, '#f8fafc', '#cbd5e1', '#94a3b8');
        drawPrism(205, 154, 0.8, 3, 4, 12, '#f8fafc', '#cbd5e1', '#94a3b8');

        // Landmark: Lapangan Tengah / Voli
        drawFlatQuad(236, 108, 0.5, 72, 82, '#99c07b', '#6e9453', 1);
        drawFlatQuad(242, 128, 0.7, 60, 42, '#cfa06b', '#f8edd8', 1);

        // Landmark: Lapangan Sepak Bola Hijau
        drawFlatQuad(102, 316, 0.5, 182, 78, '#80aa62', '#dcebd1', 1.5);
        for (let s = 0; s < 6; s++) {
            if (s % 2 === 0) {
                drawFlatQuad(104 + s * 30, 318, 0.6, 28, 74, 'rgba(155, 198, 120, 0.35)');
            }
        }
        const fldCenter = iso(193, 355, 0.8);
        ctx.save();
        ctx.beginPath();
        ctx.ellipse(fldCenter.x, fldCenter.y, 16, 8, 0, 0, Math.PI * 2);
        ctx.strokeStyle = '#f1f8ec';
        ctx.lineWidth = 1.2;
        ctx.stroke();
        ctx.restore();

        // Landmark: Kantin 1, 2, 3, 4 & Toilet & FILKOM
        drawPrism(42, 224, 0, 38, 32, 14, '#f4ede2', '#d7ae80', '#b88c5d');
        drawPrism(96, 294, 0, 36, 22, 12, '#f4ede2', '#d7ae80', '#b88c5d');
        drawPrism(446, 200, 0, 82, 32, 14, '#f4ede2', '#d7ae80', '#b88c5d');
        drawPrism(426, 260, 0, 22, 120, 14, '#f4ede2', '#d7ae80', '#b88c5d');
        drawPrism(318, 412, 0, 100, 44, 14, '#dce7d7', '#b8c9b0', '#9ab090');
        drawPrism(532, 245, 0, 56, 165, 24, '#f7f3eb', '#e0d8cb', '#cdc3b3', '#94a3b8');
        const filCenter = iso(560, 328, 24);
        labelQueue.push({ cx: filCenter.x, cy: filCenter.y, line1: 'FILKOM', line2: null, accent: '#64748b', active: false });

        // Pohon Sekolah Arsitektural Bulat pada titik-titik asli
        [[25, 25], [25, 175], [25, 360], [25, 510], [235, 35], [420, 25], [640, 200], [640, 510], [325, 565]].forEach(([tx, ty], i) => {
            drawSculpturalTree(tx, ty, 0.3, 1.0, i % 3 === 0);
        });

        // NPC Siswa mengisi lingkungan sekolah
        drawCampusNpcsAndBalls(timeSec);

        // Render Semua 8 Gedung sesuai bentuk & koordinat persis DB, bergaya krem-kayu-kaca arsitektural
        const sorted = [...state.buildings].sort((a, b) => (a.iso_x + a.iso_y) - (b.iso_x + b.iso_y));
        const zPerFloor = 16;

        sorted.forEach((b) => {
            const count = state.live.building_counts?.[b.id] || 0;
            const totalH = Math.max(22, b.floors * zPerFloor + 6);
            const isSelected = state.hoveredTarget?.type === 'building' && state.hoveredTarget.id === b.id;
            const roofColor = isSelected ? '#ffffff' : '#faf6ef';
            const sideLeft = isSelected ? '#e8dfd1' : '#dfd7c8';
            const sideRight = isSelected ? '#dad0c0' : '#d0c5b4';
            const strokeColor = isSelected ? '#2563eb' : (count > 0 ? '#10b981' : '#8d7a64');

            if (b.code === 'GD-2') {
                drawFlatQuad(b.iso_x + 8, b.iso_y + 8, 0.3, 62, b.iso_h, 'rgba(65, 48, 30, 0.16)');
                const leftRes = drawPrism(b.iso_x, b.iso_y, 0, 62, b.iso_h, totalH, roofColor, sideLeft, sideRight, strokeColor);
                drawBuildingWindows(b.iso_x, b.iso_y, 62, b.iso_h, b.floors, zPerFloor, true);

                drawFlatQuad(b.iso_x + 8, b.iso_y + 8, 0.3, b.iso_w, 60, 'rgba(65, 48, 30, 0.16)');
                const topRes = drawPrism(b.iso_x, b.iso_y, 0, b.iso_w, 60, totalH, roofColor, sideLeft, sideRight, strokeColor);
                drawBuildingWindows(b.iso_x, b.iso_y, b.iso_w, 60, b.floors, zPerFloor, true);
                drawBuildingWindows(b.iso_x, b.iso_y, b.iso_w, 60, b.floors, zPerFloor, false);

                drawPrism(b.iso_x + 22, b.iso_y + 18, totalH, 16, 12, 5, '#a6cde2', '#8e6b46', '#725332');

                state.hitRegions.push({ type: 'building', id: b.id, poly: leftRes.top });
                state.hitRegions.push({ type: 'building', id: b.id, poly: topRes.top });
            } else {
                drawFlatQuad(b.iso_x + 8, b.iso_y + 8, 0.3, b.iso_w, b.iso_h, 'rgba(65, 48, 30, 0.16)');
                const res = drawPrism(b.iso_x, b.iso_y, 0, b.iso_w, b.iso_h, totalH, roofColor, sideLeft, sideRight, strokeColor);
                drawBuildingWindows(b.iso_x, b.iso_y, b.iso_w, b.iso_h, b.floors, zPerFloor, true);
                drawBuildingWindows(b.iso_x, b.iso_y, b.iso_w, b.iso_h, b.floors, zPerFloor, false);

                drawPrism(b.iso_x + b.iso_w * 0.25, b.iso_y + b.iso_h * 0.25, totalH, 12, 10, 4, '#a6cde2', '#8e6b46', '#725332');

                state.hitRegions.push({ type: 'building', id: b.id, poly: res.top });
            }

            const buildingAvatars = state.live.avatars.filter((a) => Number(a.building_id) === Number(b.id));
            const maxListedNames = 3;
            const extraLines = buildingAvatars
                .slice(0, maxListedNames)
                .map((av) => `• ${truncate(av.name, 14)} (${av.room_code})`);
            if (buildingAvatars.length > maxListedNames) {
                extraLines.push(`+${buildingAvatars.length - maxListedNames} lainnya`);
            }

            const center = iso(
                b.iso_x + (b.code === 'GD-2' ? 88 : b.iso_w * 0.5),
                b.iso_y + (b.code === 'GD-2' ? 34 : b.iso_h * 0.5),
                totalH + 10
            );
            labelQueue.push({
                cx: center.x,
                cy: center.y,
                line1: b.code.replace('GD-', 'GEDUNG '),
                line2: `${count} aktif • ${b.floors} Lt`,
                extraLines,
                accent: count > 0 ? '#10b981' : '#3b82f6',
                active: isSelected || count > 0,
            });
        });

        drawOverlayLabels(labelQueue);
    }

    // ==================== PROPERTI FURNITURE ISOMETRIK TIAP RUANGAN (GAYA REFERENSI) ====================
    function drawRoomProps(room, timeSec) {
        const rx = room.iso_x;
        const ry = room.iso_y;
        const rw = room.iso_w;
        const rh = room.iso_h;
        const preset = room.props?.preset || 'classroom';
        const blink = Math.sin(timeSec * 5) > 0;

        // Wall AC Unit on back-right wall
        drawPrism(rx + rw - 24, ry + 2, 22, 18, 5, 6, '#ffffff', '#e2e8f0', '#cbd5e1', '#94a3b8');

        // Potted Plant corner (Architectural round plant)
        const drawPlant = (px, py) => drawSculpturalTree(px + 3.5, py + 3.5, 0.6, 0.78, false);

        // Computer Desk helper (Warm Walnut + Matte Black Monitor & Chair)
        const drawPcStation = (dx, dy, glowColor = '#38bdf8') => {
            drawPrism(dx, dy, 0, 22, 12, 9, '#8b613a', '#6c4928', '#52361c');
            drawPrism(dx + 6, dy + 2, 9, 10, 3, 7, '#22272f', '#14181e', glowColor);
            drawPrism(dx + 7, dy + 14, 0, 8, 7, 5, '#272c34', '#181b20', '#0f1216');
        };

        if (preset === 'computer_lab') {
            // Kanban / Whiteboard on back-left wall
            drawPrism(rx + 2, ry + 14, 14, 2, 34, 14, '#ffffff', '#f1f5f9', '#cbd5e1', '#94a3b8');
            // 2 rows of matte black PC stations on walnut desks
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
            drawPrism(rx + rw - 16, ry + 14, 0, 11, 11, 22, '#272c34', '#181b20', '#0f1216');
            drawFlatQuad(rx + rw - 13, ry + 18, 22.5, 4, 4, blink ? '#10b981' : '#38bdf8');
        } else if (preset === 'executive' || preset === 'office') {
            // Light cream woven area rug inside executive/office room
            drawFlatQuad(rx + 12, ry + 12, 0.7, Math.max(24, rw - 24), Math.max(20, rh - 24), '#f3ede2', '#d7cdbe', 0.8);
            drawPcStation(rx + 18, ry + 18, '#60a5fa');
            if (rw > 110) {
                drawPcStation(rx + 56, ry + 18, '#38bdf8');
            }
            // Walnut cabinet / bookshelf
            drawPrism(rx + 6, ry + rh - 22, 0, 14, 14, 18, '#8a5d36', '#694423', '#4e3116');
            // Emerald Green Sofa + Cream Table for Kepala Sekolah / Lounge
            if (preset === 'executive' && rh > 75) {
                drawPrism(rx + rw - 44, ry + rh - 26, 0, 30, 14, 8, '#16a34a', '#15803d', '#166534');
                drawPrism(rx + rw - 40, ry + rh - 40, 0, 18, 10, 5, '#faf7f2', '#e2d9cb', '#cbc0af');
            }
            drawPlant(rx + rw - 14, ry + rh - 14);
        } else if (preset === 'library') {
            for (let b = 0; b < 2; b++) {
                const bx = rx + 12 + b * 34;
                drawPrism(bx, ry + 10, 0, 24, 9, 22, '#8a5d36', '#694423', '#4e3116');
                drawPrism(bx + 2, ry + 11, 12, 18, 6, 4, '#ef4444', '#38bdf8', '#facc15');
            }
            drawFlatQuad(rx + 18, ry + rh - 36, 0.7, 50, 24, '#efe8dc', '#d6ccbc', 0.8);
            drawPrism(rx + 22, ry + rh - 32, 0, 42, 18, 8, '#c89e6c', '#a2794b', '#805c34');
            drawPlant(rx + rw - 14, ry + 14);
        } else if (preset === 'mushola') {
            for (let s = 0; s < 3; s++) {
                drawFlatQuad(rx + 16, ry + 16 + s * 20, 0.8, rw - 42, 14, '#10b981', '#a7f3d0', 1);
            }
            drawPrism(rx + rw - 22, ry + 16, 0, 14, 18, 16, '#8a5d36', '#694423', '#4e3116');
        } else if (preset === 'aula') {
            drawPrism(rx + 10, ry + 10, 0, rw - 24, 24, 7, '#c89e6c', '#a2794b', '#805c34');
            drawPrism(rx + rw * 0.45, ry + 16, 7, 12, 10, 10, '#8a5d36', '#694423', '#4e3116');
            for (let r = 0; r < 2; r++) {
                for (let c = 0; c < 4; c++) {
                    drawPrism(rx + 16 + c * 22, ry + 48 + r * 20, 0, 10, 9, 6, '#272c34', '#181b20', '#0f1216');
                }
            }
        } else if (preset === 'gym') {
            drawFlatQuad(rx + 14, ry + 16, 0.8, 34, 18, '#60a5fa', '#2563eb', 1);
            drawPrism(rx + 56, ry + 18, 0, 22, 12, 10, '#272c34', '#181b20', '#0f1216');
            drawPrism(rx + 20, ry + rh - 24, 0, 26, 10, 7, '#16a34a', '#15803d', '#166534');
        } else if (preset === 'sewing_lab') {
            for (let col = 0; col < 2; col++) {
                drawPrism(rx + 14 + col * 36, ry + 20, 0, 24, 14, 9, '#f3efe8', '#d6cdc0', '#b8ae9f');
                drawPrism(rx + 20 + col * 36, ry + 23, 9, 10, 6, 6, '#272c34', '#181b20', '#0f1216');
            }
            drawPrism(rx + rw - 18, ry + 18, 0, 8, 8, 18, '#d97757', '#b55638', '#8c3d24');
        } else if (preset === 'storage') {
            drawPrism(rx + 14, ry + 16, 0, 22, 18, 14, '#c89456', '#9f703a', '#7c5324');
            drawPrism(rx + 42, ry + 22, 0, 18, 16, 18, '#b88547', '#8f622f', '#6d471e');
        } else {
            // Classroom: Whiteboard dengan sticky note warna + Meja Guru Walnut + Meja Siswa Kayu + Kursi Hitam
            drawPrism(rx + 2, ry + 14, 12, 2, 34, 14, '#ffffff', '#f1f5f9', '#cbd5e1', '#94a3b8');
            drawPrism(rx + 14, ry + 16, 0, 20, 12, 8, '#8a5d36', '#694423', '#4e3116');
            const cols = rw > 120 ? 3 : 2;
            const rows = 2;
            for (let r = 0; r < rows; r++) {
                for (let c = 0; c < cols; c++) {
                    const dx = rx + 42 + c * 24;
                    const dy = ry + 16 + r * 26;
                    if (dx + 16 < rx + rw - 6 && dy + 16 < ry + rh - 6) {
                        drawPrism(dx, dy, 0, 14, 10, 7, '#c89e6c', '#a2794b', '#805c34');
                        drawPrism(dx + 3, dy + 12, 0, 8, 6, 4, '#272c34', '#181b20', '#0f1216');
                    }
                }
            }
            drawPlant(rx + 8, ry + rh - 14);
        }
    }

    // ==================== RENDER DETAIL GEDUNG PER LANTAI (TATA LETAK ASLI, GAYA DIORAMA) ====================
    function renderBuildingFloor(timeSec) {
        const building = state.buildings.find((b) => Number(b.id) === Number(state.selectedBuildingId));
        if (!building) return;

        const roomLabels = [];
        const avatarLabels = [];

        // Ambient shadow under floor slab
        drawFlatQuad(16, 16, -11, 424, 409, 'rgba(68, 52, 34, 0.14)');

        // Base Floor Slab (10, 10, -10, 420, 405) - Warm Oak Edge Trim + Herringbone Parquet
        drawPrism(10, 10, -10, 420, 405, 10, '#e5ceb0', '#a67d52', '#8a643d', '#7c5b37');
        drawHerringboneFloorQuad(16, 16, 0.2, 408, 393);

        const rooms = building.rooms
            .filter((r) => Number(r.floor) === Number(state.selectedFloor))
            .sort((a, b) => (a.iso_x + a.iso_y) - (b.iso_x + b.iso_y));

        const wallH = 34;

        // Pass 1: Gambar seluruh ruangan di posisi aslinya dengan karpet/ruang + partisi kaca berbingkai hitam
        rooms.forEach((room) => {
            const isSelected = Number(state.selectedRoomId) === Number(room.id) || (state.hoveredTarget?.type === 'room' && state.hoveredTarget.id === room.id);
            const preset = room.props?.preset || 'classroom';

            const padFill = isSelected
                ? 'rgba(219, 234, 254, 0.85)'
                : preset === 'computer_lab' || preset === 'aula'
                    ? 'rgba(100, 110, 125, 0.42)'
                    : preset === 'executive' || preset === 'office'
                        ? 'rgba(246, 241, 232, 0.78)'
                        : 'rgba(236, 229, 218, 0.48)';

            const floorQuad = drawFlatQuad(
                room.iso_x,
                room.iso_y,
                0.5,
                room.iso_w,
                room.iso_h,
                padFill,
                isSelected ? '#2563eb' : (room.color || '#94a3b8'),
                isSelected ? 2.4 : 1.5
            );

            // Back-left & Back-right walls: Kombinasi dinding plaster hangat + partisi kaca bingkai hitam
            if (preset === 'office' || preset === 'executive' || preset === 'computer_lab' || preset === 'library') {
                drawGlassWall(room.iso_x, room.iso_y, room.iso_x, room.iso_y + room.iso_h, 0.5, wallH, room.color, false);
                drawGlassWall(room.iso_x, room.iso_y, room.iso_x + room.iso_w, room.iso_y, 0.5, wallH, room.color, false);
            } else {
                drawPrism(room.iso_x, room.iso_y, 0.5, 4, room.iso_h, wallH, '#ebe5db', '#dad2c6', '#c9bfb1', 'rgba(87, 74, 58, 0.35)');
                drawPrism(room.iso_x, room.iso_y, 0.5, room.iso_w, 4, wallH, '#f1ece3', '#ddd5c9', '#ccc2b4', 'rgba(87, 74, 58, 0.35)');
                drawPrism(room.iso_x, room.iso_y, wallH, 4, room.iso_h, 2.5, room.color, shade(room.color, -20), shade(room.color, -12), null);
                drawPrism(room.iso_x, room.iso_y, wallH, room.iso_w, 4, 2.5, room.color, shade(room.color, -20), shade(room.color, -12), null);
            }

            drawRoomProps(room, timeSec);
            drawRoomStudentNpcs(room, timeSec);

            // Subtle front glass partition strip on offices/labs so view into room remains unobstructed
            if (preset === 'office' || preset === 'executive' || preset === 'computer_lab') {
                drawGlassWall(room.iso_x, room.iso_y + room.iso_h, room.iso_x + room.iso_w, room.iso_y + room.iso_h, 0.5, wallH, null, true);
            }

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

        // Warm Architectural Cream Studio Backdrop matching reference image
        const grad = ctx.createRadialGradient(w * 0.5, h * 0.28, 30, w * 0.5, h * 0.5, Math.max(w, h) * 0.8);
        grad.addColorStop(0, '#f7f4ee');
        grad.addColorStop(1, '#e6dfd4');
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
