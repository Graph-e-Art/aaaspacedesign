export const SITE_ROUTES = Object.freeze({
  home: '/',
  portfolio: '/#projects',
  projects: '/projects.html',
  about: '/about.html',
  faq: '/faq.html',
  privacy: '/privacy-policy.html',
  showroomMap: 'https://maps.app.goo.gl/wGLAmmhDsQhLDGoV8',
})

export const SOCIAL_LINKS = Object.freeze({
  facebook: 'https://www.facebook.com/AA.Space.Design',
  tiktok: 'https://www.tiktok.com/@aaspacedesign092',
  instagram: 'https://www.instagram.com/aa.space.design/',
})

export const INFO_PAGES = Object.freeze({
  about: Object.freeze({ title: 'About', path: SITE_ROUTES.about }),
  faq: Object.freeze({ title: 'FAQ', path: SITE_ROUTES.faq }),
  privacy: Object.freeze({ title: 'Privacy Policy', path: SITE_ROUTES.privacy }),
})
