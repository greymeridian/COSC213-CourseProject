
const KEY = "cosc219.trails";

export function saveTrails(trails) {
   localStorage.setItem(KEY, JSON.stringify(trails));
}

export function loadTrails() {
   try {
      const trails = JSON.parse(localStorage.getItem(KEY));
      return Array.isArray(trails) ? trails : [];
   } catch {
      return [];
   }
}

export function clearTrails() {
   localStorage.removeItem(KEY);
}
