const menu = document.querySelector('.menu');
const nav = document.querySelector('.links');

menu.addEventListener('click', () => {
  const open = nav.classList.toggle('open');
  menu.setAttribute('aria-expanded', open);
});

nav.querySelectorAll('a').forEach((link) => {
  link.addEventListener('click', () => {
    nav.classList.remove('open');
    menu.setAttribute('aria-expanded', 'false');
  });
});

const details = {
  dance: [
    'Dance & movement',
    'Explore both modern and traditional Nigerian dance in a supportive environment that promotes fitness, creativity, cultural connection and self-expression.'
  ],
  music: [
    'Music & singing',
    'Voice training, choir groups and open-mic opportunities help young people grow musically and share their gifts confidently.'
  ],
  faith: [
    'Faith & reading',
    'Bible reading sessions help young people understand God’s word and apply biblical principles in daily life.'
  ],
  pageant: [
    'Beauty pageant',
    'Celebrate grace, intelligence, confidence and purpose, with an emphasis on inner beauty and cultural pride.'
  ],
  culture: [
    'Cultural performance',
    'Discover and showcase cultural dances from Africa and the United States, preserving traditions and bringing youth together.'
  ],
  literacy: [
    'Spelling & literacy',
    'Spelling and word challenges encourage learning, stronger communication skills and a love of language.'
  ]
};

const dialog = document.getElementById('detail');
const title = document.getElementById('dialog-title');
const copy = document.getElementById('dialog-copy');
const label = document.getElementById('dialog-label');
const actions = document.getElementById('dialog-actions');

function inquire(topic) {
  if (dialog.open) {
    dialog.close();
  }
  document.getElementById('topic').value = topic;
  document.getElementById('contact').scrollIntoView({ behavior: 'smooth' });
  document.querySelector('[name=name]').focus({ preventScroll: true });
}

function openModal(heading, description, topic, kicker) {
  label.textContent = kicker;
  title.textContent = heading;
  copy.textContent = description;
  actions.replaceChildren();

  const button = document.createElement('button');
  button.type = 'button';
  button.className = 'btn';
  button.textContent =
    topic === 'Donation information'
      ? 'Contact us about giving'
      : 'Ask about this program';
  button.onclick = () => inquire(topic);
  actions.append(button);

  if (topic === 'Donation information') {
    const callLink = document.createElement('a');
    callLink.className = 'btn outline';
    callLink.href = 'tel:+14693640694';
    callLink.textContent = 'Call us';
    actions.append(callLink);
  }

  dialog.showModal();
}

document.querySelectorAll('[data-program]').forEach((button) => {
  button.onclick = () =>
    openModal(...details[button.dataset.program], 'Youth programs', 'Our programs');
});

document.querySelectorAll('.inquire').forEach((button) => {
  button.onclick = () => inquire(button.dataset.topic);
});

document.getElementById('donate-button').onclick = () =>
  openModal(
    'Support Youths at Heart',
    'Your generosity helps fund youth workshops, cultural activities and community events. A verified online payment link is not currently available in this redesign. Contact Youths at Heart directly for the organization’s preferred donation methods.',
    'Donation information',
    'Give with purpose'
  );

document.querySelector('.close').onclick = () => dialog.close();

dialog.addEventListener('click', (event) => {
  if (event.target === dialog) {
    dialog.close();
  }
});

document.getElementById('contact-form').addEventListener('submit', (event) => {
  event.preventDefault();
  const data = new FormData(event.target);
  location.href =
    'mailto:info@youthsatheart.org?subject=' +
    encodeURIComponent(data.get('topic') + ' — Youths at Heart inquiry') +
    '&body=' +
    encodeURIComponent(
      'Name: ' +
        data.get('name') +
        '\nEmail: ' +
        data.get('email') +
        '\n\n' +
        data.get('message')
    );
});

document.getElementById('year').textContent = new Date().getFullYear();
