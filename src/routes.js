export const SITE_ROUTES = Object.freeze({
  home: '/',
  portfolio: '/#projects',
  projects: '/projects.html',
  about: '/about.html',
  faq: '/faq.html',
  privacy: '/privacy-policy.html',
})

export const INFO_PAGES = Object.freeze({
  about: Object.freeze({ title: 'About', path: SITE_ROUTES.about }),
  faq: Object.freeze({ title: 'FAQ', path: SITE_ROUTES.faq }),
  privacy: Object.freeze({ title: 'Privacy Policy', path: SITE_ROUTES.privacy }),
})
