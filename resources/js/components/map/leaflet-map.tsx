import { useEffect, useRef, useState } from 'react';
import type {
    LayerGroup as LeafletLayerGroup,
    Map as LeafletMapInstance,
} from 'leaflet';

export type MapMarker = {
    id: string | number;
    latitude: number;
    longitude: number;
    label: string;
};

export type MapCenter = {
    latitude: number;
    longitude: number;
};

type LeafletMapProps = {
    apiKey: string;
    center?: MapCenter;
    centerMarker?: 'ring' | 'none';
    markers?: MapMarker[];
    fitMarkers?: boolean;
    interactiveMarkers?: boolean;
    radiusKm?: number;
    onPick?: (center: MapCenter) => void;
    onMarkerClick?: (id: string | number) => void;
    zoomControlPosition?: 'topleft' | 'topright';
    className?: string;
};

const DEFAULT_CENTER: MapCenter = { latitude: -2.5, longitude: 118 };
const EMPTY_MARKERS: MapMarker[] = [];
const OVERVIEW_ZOOM = 5;
const DETAIL_ZOOM = 16;
const PICK_ZOOM = 16;

type LeafletModule = typeof import('leaflet');

const PIN_ICON_HTML = `<span style="display:block;width:30px;height:30px;filter:drop-shadow(0 1px 2px rgba(0,0,0,0.35))"><svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" aria-hidden="true" style="display:block;fill:var(--color-ember);stroke:var(--color-surface)"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0Z" stroke-width="1.5" stroke-linejoin="round"/><circle cx="12" cy="10" r="2.75" style="fill:var(--color-surface);stroke:none"/></svg></span>`;

function createPinIcon(L: LeafletModule) {
    return L.divIcon({
        className: '',
        html: PIN_ICON_HTML,
        iconSize: [30, 30],
        iconAnchor: [15, 30],
        popupAnchor: [0, -28],
    });
}

/**
 * Peta Leaflet yang dimuat secara dinamis dan hanya dipasang setelah
 * komponen ter-mount di klien. Leaflet mengakses `window` saat modul
 * dievaluasi, sehingga impor statis akan merusak prerender/SSR.
 *
 * Pemasangan peta tidak bergantung pada `center`; perubahan titik ditangani
 * effect terpisah lewat `flyTo` agar instance peta tidak dibuang dan
 * dibangun ulang pada setiap pemilihan titik.
 */
export default function LeafletMap({
    apiKey,
    center,
    centerMarker = 'none',
    markers = EMPTY_MARKERS,
    fitMarkers = false,
    interactiveMarkers = true,
    radiusKm,
    onPick,
    onMarkerClick,
    zoomControlPosition = 'topleft',
    className,
}: LeafletMapProps) {
    const containerRef = useRef<HTMLDivElement>(null);
    const mapRef = useRef<LeafletMapInstance | null>(null);
    const overlaysRef = useRef<LeafletLayerGroup | null>(null);
    const initialCenterRef = useRef(center ?? DEFAULT_CENTER);
    const onPickRef = useRef(onPick);
    const onMarkerClickRef = useRef(onMarkerClick);
    const [ready, setReady] = useState(false);
    // Peta sering dipasang tersembunyi (tab peta di mobile). Ukuran berubah
    // saat ditampilkan, jadi `fitBounds` perlu dijalankan ulang.
    const [resizeTick, setResizeTick] = useState(0);

    const pickable = onPick !== undefined;
    const latitude = center?.latitude;
    const longitude = center?.longitude;

    onPickRef.current = onPick;
    onMarkerClickRef.current = onMarkerClick;

    useEffect(() => {
        let cancelled = false;
        let resizeObserver: ResizeObserver | null = null;

        void (async () => {
            const L = await import('leaflet');
            await import('leaflet/dist/leaflet.css');

            if (cancelled || !containerRef.current || mapRef.current) {
                return;
            }

            const initialCenter = initialCenterRef.current;
            const map = L.map(containerRef.current, {
                center: [initialCenter.latitude, initialCenter.longitude],
                zoom: OVERVIEW_ZOOM,
                zoomControl: false,
            });
            L.control.zoom({ position: zoomControlPosition }).addTo(map);
            mapRef.current = map;
            overlaysRef.current = L.layerGroup().addTo(map);

            map.on('click', (event) => {
                onPickRef.current?.({
                    latitude: event.latlng.lat,
                    longitude: event.latlng.lng,
                });
            });

            L.tileLayer(
                `https://maps.geoapify.com/v1/tile/osm-bright/{z}/{x}/{y}.png?apiKey=${encodeURIComponent(apiKey)}`,
                {
                    attribution:
                        '&copy; OpenStreetMap contributors &copy; Geoapify',
                    maxZoom: 19,
                },
            ).addTo(map);

            resizeObserver = new ResizeObserver(() => {
                map.invalidateSize();
                setResizeTick((tick) => tick + 1);
            });
            resizeObserver.observe(containerRef.current);

            setReady(true);
        })();

        return () => {
            cancelled = true;
            resizeObserver?.disconnect();
            setReady(false);
            mapRef.current?.remove();
            mapRef.current = null;
            overlaysRef.current = null;
        };
    }, [apiKey, zoomControlPosition]);

    useEffect(() => {
        const map = mapRef.current;

        if (!ready || map === null || latitude === undefined) {
            return;
        }

        if (longitude === undefined) {
            return;
        }

        // Peta hasil pencarian memusatkan lingkaran radius, bukan kota:
        // fitBounds menjadikan lingkaran radius batas pandang peta.
        if (radiusKm !== undefined) {
            let cancelled = false;

            void (async () => {
                const L = await import('leaflet');

                if (cancelled) {
                    return;
                }

                map.fitBounds(
                    L.latLng(latitude, longitude).toBounds(radiusKm * 2000),
                    { padding: [32, 32], maxZoom: 16 },
                );
            })();

            return () => {
                cancelled = true;
            };
        }

        // Peta dengan beberapa titik (mis. detail kost dan lokasi sekitarnya)
        // dibingkai oleh effect penanda, bukan dipusatkan ke satu titik.
        if (fitMarkers) {
            return;
        }

        const isDefaultCenter =
            latitude === DEFAULT_CENTER.latitude &&
            longitude === DEFAULT_CENTER.longitude;

        const zoom = isDefaultCenter
            ? OVERVIEW_ZOOM
            : pickable
              ? PICK_ZOOM
              : DETAIL_ZOOM;

        map.flyTo([latitude, longitude], zoom, {
            duration: 0.6,
        });
    }, [
        latitude,
        longitude,
        pickable,
        fitMarkers,
        radiusKm,
        ready,
        resizeTick,
    ]);

    useEffect(() => {
        let cancelled = false;

        void (async () => {
            const L = await import('leaflet');
            const overlays = overlaysRef.current;
            const map = mapRef.current;

            if (cancelled || !overlays || !map) {
                return;
            }

            overlays.clearLayers();

            for (const marker of markers) {
                const popup = document.createElement('span');
                popup.textContent = marker.label;

                const pin = L.marker([marker.latitude, marker.longitude], {
                    icon: createPinIcon(L),
                })
                    .bindPopup(popup)
                    .addTo(overlays);

                pin.on('click', () => onMarkerClickRef.current?.(marker.id));
            }

            if (fitMarkers && radiusKm === undefined) {
                const points: [number, number][] = markers.map((marker) => [
                    marker.latitude,
                    marker.longitude,
                ]);

                if (latitude !== undefined && longitude !== undefined) {
                    points.push([latitude, longitude]);
                }

                if (points.length > 0) {
                    map.fitBounds(L.latLngBounds(points), {
                        padding: [40, 40],
                        maxZoom: DETAIL_ZOOM,
                    });
                }
            }

            if (latitude === undefined || longitude === undefined) {
                return;
            }

            // Penanda titik utama: cincin, bukan pin, agar tidak tertukar
            // dengan pin hasil pencarian atau tempat di sekitar.
            if (radiusKm !== undefined || centerMarker === 'ring') {
                L.marker([latitude, longitude], {
                    icon: L.divIcon({
                        className: '',
                        html: '<span style="box-sizing:border-box;display:block;width:22px;height:22px;border-radius:9999px;border:3px solid var(--color-ember);background:var(--color-surface);box-shadow:0 0 0 2px var(--color-surface),0 1px 4px rgba(0,0,0,0.35)"></span>',
                        iconSize: [22, 22],
                        iconAnchor: [11, 11],
                    }),
                    interactive: false,
                    keyboard: false,
                    zIndexOffset: 1000,
                    title:
                        radiusKm === undefined
                            ? 'Lokasi kost'
                            : 'Lokasi pencarian',
                }).addTo(overlays);
            }

            if (radiusKm !== undefined) {
                L.circle([latitude, longitude], {
                    radius: radiusKm * 1000,
                    color: '#4B5563',
                    fillOpacity: 0.05,
                }).addTo(overlays);
            }

            if (pickable) {
                const pickMarker = L.marker([latitude, longitude], {
                    draggable: true,
                    icon: createPinIcon(L),
                }).addTo(overlays);

                pickMarker.on('dragend', () => {
                    const position = pickMarker.getLatLng();

                    onPickRef.current?.({
                        latitude: position.lat,
                        longitude: position.lng,
                    });
                });
            }
        })();

        return () => {
            cancelled = true;
        };
    }, [
        latitude,
        longitude,
        markers,
        fitMarkers,
        centerMarker,
        interactiveMarkers,
        radiusKm,
        ready,
        resizeTick,
        pickable,
    ]);

    return (
        <div
            ref={containerRef}
            className={className ?? 'h-96 w-full rounded-lg border'}
        />
    );
}
