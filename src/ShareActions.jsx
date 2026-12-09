import React, { useState } from 'react'
import { Check, Copy, ExternalLink } from 'lucide-react'

async function copyText(text) {
  if (navigator.clipboard?.writeText) {
    await navigator.clipboard.writeText(text)
    return
  }

  const field = document.createElement('textarea')
  field.value = text
  field.setAttribute('readonly', '')
  field.style.position = 'fixed'
  field.style.opacity = '0'
  document.body.appendChild(field)
  field.select()
  const copied = document.execCommand('copy')
  field.remove()
  if (!copied) throw new Error('Clipboard copy failed')
}

export default function ShareActions({ href, label }) {
  const [copied, setCopied] = useState(false)

  const handleCopy = async () => {
    try {
      await copyText(href)
      setCopied(true)
      window.setTimeout(() => setCopied(false), 1800)
    } catch {
      setCopied(false)
    }
  }

  return (
    <div className="modal-share-actions" aria-label={`${label} link actions`}>
      <a href={href} target="_blank" rel="noopener noreferrer" aria-label={`Open ${label} in a new tab`} title={`Open ${label}`}>
        <ExternalLink size={16} aria-hidden="true" />
      </a>
      <button type="button" onClick={handleCopy} aria-label={copied ? `${label} link copied` : `Copy ${label} link`} title={copied ? 'Link copied' : 'Copy link'}>
        {copied ? <Check size={16} aria-hidden="true" /> : <Copy size={16} aria-hidden="true" />}
      </button>
    </div>
  )
}
