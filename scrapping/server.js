import express from "express";
import puppeteer from "puppeteer";
import AxeBuilder from "@axe-core/puppeteer";

const app = express();
app.use(express.json());
app.use(express.static(".")); // sirve index.html

app.post("/analizar", async (req, res) => {
  const { url } = req.body;
  if (!url) return res.status(400).json({ error: "Falta la URL" });

  try {
    const browser = await puppeteer.launch({ headless: "new" });
    const page = await browser.newPage();
    await page.goto(url, { waitUntil: "networkidle2", timeout: 60000 });

    const resultados = await new AxeBuilder({ page }).analyze();

    await browser.close();
    res.json(resultados.violations); // devolvemos solo las violaciones
  } catch (err) {
    console.error(err);
    res.status(500).json({ error: "Error al analizar la página" });
  }
});

app.listen(3000, () => {
  console.log("Servidor corriendo en http://localhost:3000");
});
