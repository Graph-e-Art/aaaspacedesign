import React, { useEffect, useState } from 'react'
import { ArrowUpRight, Building2, Check, Hammer, Home, Mail, MapPin, MessageCircle, Phone, X } from 'lucide-react'
import { SITE_ROUTES } from './routes.js'
import './contact-modal.css'

const STUDIO_PHOTO = '/assets/drive-gallery/selected/custom-sofa-feature.jpeg'
const PHONE_HREF = 'tel:+923062614528'
const PHONE_DISPLAY = '+92 306 2614528'
const WHATSAPP_HREF = 'https://wa.me/923062614528'
const EMAIL = 'info@aaspacedesign.com'

const PROJECT_TYPES = [
  { value: 'Residential', label: 'Residential', hint: 'Homes & apartments', Icon: Home },
  { value: 'Commercial', label: 'Commercial', hint: 'Offices & retail', Icon: Building2 },
  { value: 'Renovation', label: 'Renovation', hint: 'Refresh & fit-out', Icon: Hammer },
]

const BUDGET_PRESETS = [
  'Under PKR 1M',
  'PKR 1M – 2.5M',
  'PKR 2.5M – 6M',
  'PKR 6M+',
  'Flexible',
]

export default function ContactModal({
  onClose,
  preferredCallDefaults,
  submitted,
  setSubmitted,
  submitting,
  setSubmitting,
  formError,
  setFormError,
}) {
  const [projectType, setProjectType] = useState('Residential')
  const [budgetRange, setBudgetRange] = useState('')

  useEffect(() => {
    const previousOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    return () => {
      document.body.style.overflow = previousOverflow
    }
  }, [])

  const handleSubmit = async (event) => {
    event.preventDefault()
    setSubmitting(true)
    setFormError('')
    const form = event.currentTarget
    const payload = Object.fromEntries(new FormData(form).entries())
    try {
      const response = await fetch('/api/submit-enquiry.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      })
      const result = await response.json()
      if (!response.ok || !result.ok) {
        throw new Error(result.message || 'Submission failed.')
      }
      setSubmitted(true)
      setBudgetRange('')
      form.reset()
    } catch (error) {
      setFormError(error.message || 'We could not submit your enquiry. Please try again.')
    } finally {
      setSubmitting(false)
    }
  }

  const handleBudgetPreset = (preset) => {
    setBudgetRange((current) => (current === preset ? '' : preset))
  }

  const handleReset = () => {
    setFormError('')
    setSubmitted(false)
    setProjectType('Residential')
    setBudgetRange('')
  }

  return (
    <div
      className="aa-contact-backdrop"
      role="dialog"
      aria-modal="true"
      aria-labelledby="aa-contact-title"
      onClick={onClose}
    >
      <div className="aa-contact-shell" onClick={(event) => event.stopPropagation()}>
        <aside className="aa-contact-rail" aria-label="Studio contact details">
          <figure className="aa-contact-vignette">
            <img
              src={STUDIO_PHOTO}
              alt="Dark brown tufted custom sofa with a woven outer frame."
              loading="eager"
            />
            <figcaption>
              <span>Custom sofa</span>
              <span aria-hidden="true">·</span>
              <span>AA Associate</span>
            </figcaption>
          </figure>

          <div className="aa-contact-rail-intro">
            <span className="aa-contact-rule" aria-hidden="true" />
            <p className="aa-contact-eyebrow">AA Associate · Karachi</p>
            <h3 className="aa-contact-rail-heading">Interiors shaped around real use.</h3>
            <p className="aa-contact-heritage">
              Experience dating back to before 1985 — custom sofas, joinery, and coordinated turnkey execution.
            </p>
          </div>

          <div className="aa-contact-channels">
            <a className="aa-contact-channel" href={PHONE_HREF}>
              <span className="aa-contact-channel-icon" aria-hidden="true"><Phone size={16} /></span>
              <span className="aa-contact-channel-copy">
                <span className="aa-contact-channel-label">Call us</span>
                <span className="aa-contact-channel-value">{PHONE_DISPLAY}</span>
              </span>
              <ArrowUpRight className="aa-contact-channel-arrow" size={14} aria-hidden="true" />
            </a>

            <a className="aa-contact-channel" href={WHATSAPP_HREF} target="_blank" rel="noopener noreferrer">
              <span className="aa-contact-channel-icon is-whatsapp" aria-hidden="true"><MessageCircle size={16} /></span>
              <span className="aa-contact-channel-copy">
                <span className="aa-contact-channel-label">WhatsApp</span>
                <span className="aa-contact-channel-value">Message our team</span>
              </span>
              <ArrowUpRight className="aa-contact-channel-arrow" size={14} aria-hidden="true" />
            </a>

            <a className="aa-contact-channel" href={`mailto:${EMAIL}`}>
              <span className="aa-contact-channel-icon" aria-hidden="true"><Mail size={16} /></span>
              <span className="aa-contact-channel-copy">
                <span className="aa-contact-channel-label">Email</span>
                <span className="aa-contact-channel-value">{EMAIL}</span>
              </span>
              <ArrowUpRight className="aa-contact-channel-arrow" size={14} aria-hidden="true" />
            </a>
          </div>

          <a className="aa-contact-map-link" href={SITE_ROUTES.showroomMap} target="_blank" rel="noopener noreferrer">
            <MapPin size={15} aria-hidden="true" />
            <span>Visit our showroom · Karachi</span>
            <ArrowUpRight size={14} aria-hidden="true" />
          </a>
        </aside>

        <section className="aa-contact-panel">
          <header className="aa-contact-header">
            <div>
              <p className="aa-contact-eyebrow">Studio Brief</p>
              <h2 id="aa-contact-title">Tell us what your space needs next.</h2>
              <p className="aa-contact-subtitle">
                Share a few details about your space and our team will prepare a thoughtful starting conversation.
              </p>
            </div>
            <button type="button" className="aa-contact-close" onClick={onClose} aria-label="Close contact form">
              <span>Close</span>
              <X size={16} aria-hidden="true" />
            </button>
          </header>

          <nav className="aa-contact-mobile-bar" aria-label="Quick contact options">
            <a href={PHONE_HREF}><Phone size={15} aria-hidden="true" /><span>Call</span></a>
            <a href={WHATSAPP_HREF} target="_blank" rel="noopener noreferrer" className="is-primary"><MessageCircle size={15} aria-hidden="true" /><span>WhatsApp</span></a>
            <a href={`mailto:${EMAIL}`}><Mail size={15} aria-hidden="true" /><span>Email</span></a>
            <a href={SITE_ROUTES.showroomMap} target="_blank" rel="noopener noreferrer" className="aa-contact-mobile-map">
              <MapPin size={14} aria-hidden="true" />
              <span>Visit our showroom · Karachi</span>
              <ArrowUpRight size={13} aria-hidden="true" />
            </a>
          </nav>

          {submitted ? (
            <div className="aa-contact-success" role="status">
              <span className="aa-contact-success-icon" aria-hidden="true">
                <Check size={24} strokeWidth={2.2} />
              </span>
              <p className="aa-contact-eyebrow">Enquiry Received</p>
              <h3>Thank you — your brief is with us.</h3>
              <p>
                We have received your project details and our team will reach out shortly using your preferred contact method.
              </p>
              <div className="aa-contact-success-actions">
                <a className="aa-contact-btn aa-contact-btn-primary" href={WHATSAPP_HREF} target="_blank" rel="noopener noreferrer">
                  <MessageCircle size={16} aria-hidden="true" />
                  <span>Continue on WhatsApp</span>
                  <ArrowUpRight size={15} aria-hidden="true" />
                </a>
                <button type="button" className="aa-contact-btn aa-contact-btn-secondary" onClick={handleReset}>
                  Send another enquiry
                </button>
              </div>
            </div>
          ) : (
            <form className="aa-contact-form" onSubmit={handleSubmit}>
              <fieldset className="aa-contact-type-group">
                <legend className="aa-contact-label">Project type <span className="aa-contact-req" aria-hidden="true">*</span></legend>
                <div className="aa-contact-type-grid">
                  {PROJECT_TYPES.map(({ value, label, hint, Icon }) => {
                    const selected = projectType === value
                    return (
                      <label key={value} className={`aa-contact-type-card${selected ? ' is-selected' : ''}`}>
                        <input
                          type="radio"
                          name="project_type"
                          value={value}
                          checked={selected}
                          onChange={() => setProjectType(value)}
                          required
                        />
                        <span className="aa-contact-type-icon" aria-hidden="true"><Icon size={16} strokeWidth={1.7} /></span>
                        <span className="aa-contact-type-text">
                          <strong>{label}</strong>
                          <small>{hint}</small>
                        </span>
                      </label>
                    )
                  })}
                </div>
              </fieldset>

              <div className="aa-contact-grid-2">
                <label className="aa-contact-field">
                  <span className="aa-contact-label">Name <span className="aa-contact-req" aria-hidden="true">*</span></span>
                  <input name="name" required autoComplete="name" placeholder="Your full name" />
                </label>
                <label className="aa-contact-field">
                  <span className="aa-contact-label">Email <span className="aa-contact-req" aria-hidden="true">*</span></span>
                  <input name="email" type="email" required autoComplete="email" placeholder="you@example.com" />
                </label>
              </div>

              <div className="aa-contact-grid-2">
                <label className="aa-contact-field">
                  <span className="aa-contact-label">Phone / WhatsApp <span className="aa-contact-req" aria-hidden="true">*</span></span>
                  <input name="phone_whatsapp" type="tel" required autoComplete="tel" placeholder="+92 3XX XXXXXXX" />
                </label>
                <label className="aa-contact-field">
                  <span className="aa-contact-label">City <span className="aa-contact-req" aria-hidden="true">*</span></span>
                  <input name="city" required autoComplete="address-level2" placeholder="e.g. Karachi" />
                </label>
              </div>

              <div className="aa-contact-field aa-contact-budget-block">
                <label htmlFor="aa-contact-budget" className="aa-contact-label">Estimated budget <span className="aa-contact-optional">(optional)</span></label>
                <div className="aa-contact-chips" role="group" aria-label="Quick budget ranges">
                  {BUDGET_PRESETS.map((preset) => (
                    <button
                      key={preset}
                      type="button"
                      className={`aa-contact-chip${budgetRange === preset ? ' is-active' : ''}`}
                      aria-pressed={budgetRange === preset}
                      onClick={() => handleBudgetPreset(preset)}
                    >
                      {preset}
                    </button>
                  ))}
                </div>
                <input
                  id="aa-contact-budget"
                  name="budget_range"
                  value={budgetRange}
                  onChange={(event) => setBudgetRange(event.target.value)}
                  placeholder="Or enter a custom range, e.g. PKR 1,500,000"
                />
              </div>

              <fieldset className="aa-contact-call-strip">
                <legend className="aa-contact-label">Preferred call <span className="aa-contact-optional">(local time)</span></legend>
                <div className="aa-contact-grid-2">
                  <label className="aa-contact-field">
                    <span className="aa-contact-sublabel">Date</span>
                    <input
                      name="preferred_call_date"
                      type="date"
                      min={preferredCallDefaults.date}
                      defaultValue={preferredCallDefaults.date}
                    />
                  </label>
                  <label className="aa-contact-field">
                    <span className="aa-contact-sublabel">Time</span>
                    <input
                      name="preferred_call_time"
                      type="time"
                      defaultValue={preferredCallDefaults.time}
                    />
                  </label>
                </div>
              </fieldset>

              <label className="aa-contact-field">
                <span className="aa-contact-label">Project brief <span className="aa-contact-req" aria-hidden="true">*</span></span>
                <textarea
                  name="message"
                  required
                  rows="3"
                  placeholder="Tell us about your room or workspace, furniture or fit-out requirements, and preferred timeline…"
                />
              </label>

              <input name="website" className="aa-contact-honeypot" tabIndex="-1" autoComplete="off" aria-hidden="true" />

              <div className="aa-contact-submit">
                {formError && <p className="aa-contact-error" role="alert">{formError}</p>}
                <button className="aa-contact-btn aa-contact-btn-primary aa-contact-btn-submit" type="submit" disabled={submitting}>
                  <span>{submitting ? 'Sending brief…' : 'Send enquiry'}</span>
                  {!submitting && <ArrowUpRight size={17} aria-hidden="true" />}
                </button>
                <p className="aa-contact-note">No obligation · Your details are kept private for project follow-up only.</p>
              </div>
            </form>
          )}
        </section>
      </div>
    </div>
  )
}
