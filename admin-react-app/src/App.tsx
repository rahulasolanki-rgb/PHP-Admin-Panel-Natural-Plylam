const materials = [
  {
    name: 'Birch Veneer (3/4")',
    details: '48 Sheets • $85.00/ea',
    total: '$4,080.00',
    image:
      'https://lh3.googleusercontent.com/aida-public/AB6AXuBdTyANJXkZqat9UIZiuFuorzGdHGqGWEU8l7kYQSZNoI5zDKj8tV55HGz2zMVqvoR9GpaQNwXddixR-PGTmMhTxiCYMb1Sr9fct21kXXOQREFsx8p_fvepA9HrsxoZG_Pn6Ab1BtGsU3qZJOnCAcTIC8d-_UwQwcUxN-VarI-V-isM-6OmkGOz46mDlk12DHRnQ0uFnCFVLDBWWZRlUQ4CYHUT5Rfn-4BcdNFPloqvXU7iLoqNCNj_pcJMZzwIOpoiMMB8D5ogdPw',
  },
  {
    name: 'Marine Plywood (1/2")',
    details: '36 Sheets • $122.50/ea',
    total: '$4,410.00',
    image:
      'https://lh3.googleusercontent.com/aida-public/AB6AXuARQGBxOl6AyoYKKg5NFHNrIPLD-HU0xRKH9B3BfQUfZO681zyelvM-dO8LK3NWodAQ9V47m9-0LSTZoEqmisLFqeY9dldxXXiBLHEINr58w6PE1pa231LjN2hoCM-6F1pa4aEgl_jG8elziqeq8uDzaUemLoytGf5Jjuz3-eaD0qyEki_Bb8o7LjKo3_5hNW4_4TX_aGNeMhArLEu06PQEgt-PtrpbKEKATK3tCj-29CB4xw0ihMVXviC-pxpXizwzLOuKZFMgSDk',
  },
  {
    name: 'Oak Finish Trim',
    details: '150 Units • $14.81/ea',
    total: '$2,221.80',
    image:
      'https://lh3.googleusercontent.com/aida-public/AB6AXuCwaN9EUBzTyjm2e1DEHQGFFcMy-a4VTW4ChVyGMc_bKI_kPWxlP55D8P8D0LAhKTnVoqw6nTxMdmO28-TGR3rtcB90_QNU3pwepWx9lAbh84dumSTnbmI-Fbd5gEUVlAjwCAE1foofPlHYgV24oJA4idERGMpjUgu-0wH512e8ug3IpJZFl5HoOp9RETcqKqz1QbqUeXejttFYqnvV1uFFK_aHu2f9tw7SOSIFcptFQjsjfIcGSs8ZbWE2L-YUmipCL-pJI9c8Bt4',
  },
];

export default function App() {
  return (
    <main className="receipt-page">
      <section className="receipt-card">
        <header className="top-bar">
          <span className="material-symbols-outlined">arrow_back</span>
          <h1>Order Receipt</h1>
          <span className="material-symbols-outlined">share</span>
        </header>

        <section className="company-block">
          <div className="icon-wrap">
            <span className="material-symbols-outlined">inventory_2</span>
          </div>
          <div>
            <h2>Oakridge Construction</h2>
            <p>Order #NPC-8821</p>
            <p>Placed on Oct 24, 2023</p>
          </div>
        </section>

        <section className="status-card">
          <div className="status-head">
            <p>CURRENT STATUS</p>
            <span>SHIPPED</span>
          </div>
          <h3>In Transit</h3>
          <p className="eta"><span className="material-symbols-outlined">local_shipping</span>Estimated arrival: Oct 28, 2023</p>
        </section>

        <section>
          <h4>TRACK PROGRESS</h4>
          <div className="timeline">
            {[
              ['check', 'Order Placed', 'Oct 24, 09:15 AM', true],
              ['check', 'Processing', 'Oct 25, 11:30 AM', true],
              ['local_shipping', 'Shipped', 'Oct 26, 04:45 PM', true],
              ['inventory', 'Delivered', 'Pending', false],
            ].map(([icon, title, time, done], idx) => (
              <div className="timeline-item" key={title}>
                <div className={`dot ${done ? 'done' : ''}`}>
                  <span className="material-symbols-outlined">{icon}</span>
                </div>
                {idx < 3 ? <div className={`line ${done ? 'done' : ''}`} /> : null}
                <div className="timeline-text">
                  <p className={done ? 'active' : 'inactive'}>{title}</p>
                  <small>{time}</small>
                </div>
              </div>
            ))}
          </div>
        </section>

        <section>
          <h4>ORDER MATERIALS</h4>
          <div className="materials">
            {materials.map((item) => (
              <article className="material-row" key={item.name}>
                <div className="material-image" style={{ backgroundImage: `url('${item.image}')` }} />
                <div>
                  <p className="name">{item.name}</p>
                  <p className="details">{item.details}</p>
                </div>
                <p className="amount">{item.total}</p>
              </article>
            ))}
          </div>
        </section>

        <section className="two-cols">
          <article>
            <p className="caption">SHIPPING ADDRESS</p>
            <p>Oakridge Construction<br />882 Woodcutter Road<br />Portland, OR 97201</p>
          </article>
          <article>
            <p className="caption">PAYMENT METHOD</p>
            <p><span className="material-symbols-outlined">credit_card</span> Ending in •• 4492</p>
          </article>
        </section>

        <section className="totals">
          <div><span>Subtotal</span><span>$10,711.80</span></div>
          <div><span>Shipping</span><span className="blue">FREE</span></div>
          <div><span>Estimated Tax</span><span>$0.00</span></div>
          <hr />
          <div className="grand"><strong>Grand Total</strong><strong>$10,711.80</strong></div>
        </section>

        <footer className="actions">
          <button className="primary"><span className="material-symbols-outlined">download</span>Download Invoice</button>
          <button className="icon-btn"><span className="material-symbols-outlined">share</span></button>
        </footer>
      </section>
    </main>
  );
}
