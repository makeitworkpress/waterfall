import * as esbuild from "esbuild";
import { lessLoader } from "esbuild-plugin-less";
import path from "path";
import { fileURLToPath } from "url";

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const isWatch = process.argv.includes("--watch");

const ctx = await esbuild.context({
  absWorkingDir: __dirname,
  entryPoints: [
    { in: "assets/less/waterfall.less", out: "css/waterfall.min" },
    { in: "assets/js/waterfall.js", out: "js/waterfall.min" },
  ],
  bundle: true,
  outdir: "assets",
  format: "iife",
  platform: "browser",
  target: "es2022",
  minify: !isWatch,
  sourcemap: isWatch ? "inline" : false,
  // Images are not bundled. If used, their urls should be relative to assets/css.
  external: ["*.gif", "*.png", "*.svg"],
  plugins: [
    // Partials write their urls relative to assets/css, so LESS should not rewrite them.
    lessLoader({ relativeUrls: false }),
    {
      name: "rebuild-notify",
      setup(build) {
        build.onEnd((result) => {
          console.log(`Build ended with ${result.errors.length} errors`);
        });
      },
    },
  ],
});

if (isWatch) {
  await ctx.watch();
  console.log("Watching for changes...");
} else {
  try {
    await ctx.rebuild();
  } catch {
    // esbuild has already logged the errors
    process.exitCode = 1;
  } finally {
    await ctx.dispose();
  }
}
