export const TRAILS = [
    { name: "Knox Mountain", km: 2.8, rating: "moderate", gain: 250, closed: false, visits: 4200 },
    { name: "Mission Creek", km: 16.0, rating: "easy", gain: 90, closed: false, visits: 3100 },
    { name: "Myra Canyon", km: 12.0, rating: "easy", gain: 120, closed: false, visits: 8800, surface: "gravel" },
    { name: "Bear Creek", km: 5.5, rating: "moderate", gain: 310, closed: false, visits: 2600 },
    { name: "Rose Valley", km: 7.2, rating: "moderate", gain: 280, closed: true, visits: 1400 },
    { name: "Kalamoir", km: 3.1, rating: "easy", gain: 60, closed: false, visits: 1900 },
    { name: "Pincushion Peak", km: 4.0, rating: "hard", gain: 460, closed: false, visits: 1100 },
    { name: "Spion Kop", km: 9.5, rating: "hard", gain: 520, closed: true, visits: 700 },
    { name: "Gillard Trail", km: 6.4, rating: "hard", gain: 610, closed: false, visits: 950, surface: "singletrack" },
    { name: "Paul's Tomb", km: 4.8, rating: "easy", gain: 110, closed: false, visits: 3300 }
];

export function openTrails(trails) {
    return trails.filter(trail => !trail.closed);
}

export function sortedByDistance(trails) {
    return [...trails].sort((a, b) => a.km - b.km);
}

export function steepness(trail) {
    return Math.round(trail.gain / trail.km);
}

export function steepestTrail(trails) {
    return trails.reduce((best, trail) =>
        !best || steepness(trail) > steepness(best) ? trail : best,
        undefined
    );
}

export function report(trails) {
    const open = openTrails(trails);
    const distance = open.reduce((sum, trail) => sum + trail.km, 0);

    return {
        total: trails.length,
        open: open.length,
        openKm: Math.round(distance * 10) / 10
    };
}
