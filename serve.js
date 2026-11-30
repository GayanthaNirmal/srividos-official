const http = require("http");
const fs = require("fs");
const path = require("path");
const root = path.resolve(__dirname);
const types = { ".html": "text/html", ".css": "text/css", ".js": "text/javascript",
  ".mp4": "video/mp4", ".otf": "font/otf", ".ttf": "font/ttf", ".svg": "image/svg+xml" };

http.createServer((req, res) => {
  const url = decodeURIComponent(req.url.split("?")[0]);
  let file = path.join(root, url === "/" ? "index.html" : url);
  if (!file.startsWith(root)) { res.writeHead(403).end(); return; }
  fs.stat(file, (err, st) => {
    if (err || st.isDirectory()) { res.writeHead(404).end("not found"); return; }
    const type = types[path.extname(file).toLowerCase()] || "application/octet-stream";
    const range = req.headers.range;
    if (range && type === "video/mp4") {
      const m = /bytes=(\d*)-(\d*)/.exec(range);
      const start = parseInt(m[1] || "0", 10);
      const end = m[2] ? parseInt(m[2], 10) : st.size - 1;
      res.writeHead(206, { "Content-Type": type, "Accept-Ranges": "bytes",
        "Content-Range": `bytes ${start}-${end}/${st.size}`, "Content-Length": end - start + 1 });
      fs.createReadStream(file, { start, end }).pipe(res);
    } else {
      res.writeHead(200, { "Content-Type": type, "Content-Length": st.size, "Accept-Ranges": "bytes" });
      fs.createReadStream(file).pipe(res);
    }
  });
}).listen(4322, () => console.log("static server on http://localhost:4322"));
