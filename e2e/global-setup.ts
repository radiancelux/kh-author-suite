export default async function globalSetup(): Promise<void> {
  const base = (process.env.PLAYGROUND_URL || 'http://127.0.0.1:9400').replace(/\/$/, '');
  const deadline = Date.now() + 300_000;

  while (Date.now() < deadline) {
    try {
      const [bookRes, heroRes] = await Promise.all([
        fetch(`${base}/book-demo/`),
        fetch(`${base}/hero-demo-post/`),
      ]);
      const bookHtml = await bookRes.text();
      const heroHtml = await heroRes.text();
      if (
        bookRes.ok &&
        heroRes.ok &&
        bookHtml.includes('kh-flip-toggle') &&
        bookHtml.includes('kh-book-stage') &&
        heroHtml.includes('Hero Demo Post') &&
        !heroHtml.includes('itemprop="headline">KH Demo Home')
      ) {
        return;
      }
    } catch {
      // Playground still booting.
    }
    await new Promise((r) => setTimeout(r, 1500));
  }

  throw new Error('WordPress Playground seed did not become ready in time');
}