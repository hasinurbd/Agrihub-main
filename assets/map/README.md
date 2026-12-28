# AgriHub 3D map

`agri-map.js` is the finished file the pages load. It needs no internet and no build step.

Only if you change something in `src/`, rebuild it with Node.js:

```bash
npm install
npm run build
```

- `src/index.js`: buttons, labels, details card, mouse and keyboard
- `src/world.js`: the 3D view (three.js, MIT licence)
- `src/flat.js`: the flat map for browsers without WebGL
- `src/terrain.js`: fields, rivers and shoreline
- `src/bangladesh.json`: outline and rivers as longitude, latitude

The records come from `includes/map_box.php`, which reads the `district_supply` view.
