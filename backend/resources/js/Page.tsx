import { useEffect, useState } from 'react'
import ReactMarkdown from 'react-markdown'
import remarkGfm from 'remark-gfm'

type Language = 'en' | 'gu' | 'hi'

const languages: { code: Language; label: string }[] = [
  { code: 'en', label: '🇬🇧 English' },
  { code: 'gu', label: '🇮🇳 ગુજરાતી' },
  { code: 'hi', label: '🇮🇳 हिंदी' },
]

const popularTopics = [
  'OOP Concepts',
  'Dependency Injection',
  'di.xml',
  'Object Manager',
  'Factory Pattern',
  'Proxy Pattern',
  'Singleton Pattern',
  'Repository Pattern',
  'Service Contracts',
  'Plugins',
  'Preferences',
  'Virtual Types',
  'Observers',
  'Events',
  'Interceptors',
  'Dependency Injection Types',
  'Area Configuration',
  'Module Development',
  'Module Sequence',
  'Setup Upgrade Schema',
  'Data Patches',
  'Declarative Schema',
  'EAV vs Flat Tables',
  'Collections',
  'Resource Models',
  'Magento Cache',
  'Full Page Cache',
  'Indexers',
  'Cron Jobs',
  'Message Queue',
  'GraphQL',
  'REST API',
  'Web API Authentication',
  'Custom API Development',
  'Admin Grid',
  'UI Components',
  'Layout XML',
  'Block vs ViewModel',
  'Knockout JS',
  'RequireJS',
  'Checkout Customization',
  'Quote and Order',
  'Cart Price Rules',
  'Sales Rules',
  'Multi Source Inventory',
  'Website Store Store View',
  'Customer Attributes',
  'Product Attributes',
  'Custom Product Type',
  'B2B Commerce',
  'Company Accounts',
  'Negotiable Quotes',
  'Performance Optimization',
  'Database Optimization',
  'ElasticSearch / OpenSearch',
  'Varnish',
  'Redis',
  'Composer',
  'Magento CLI Commands',
  'Deployment',
  'Security',
  'Hyva Theme',
  'PWA Studio',
  'Magento Cloud',
]

const API_URL = '/api'

function Page() {
  const [topic, setTopic] = useState('')
  const [content, setContent] = useState('')
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const [hasSearched, setHasSearched] = useState(false)
  const [cached, setCached] = useState(false)

  const [language, setLanguage] = useState<Language>(() => {
    const savedLanguage = localStorage.getItem('preferred-language')

    if (
      savedLanguage === 'en' ||
      savedLanguage === 'gu' ||
      savedLanguage === 'hi'
    ) {
      return savedLanguage
    }

    return 'en'
  })

  useEffect(() => {
    localStorage.setItem('preferred-language', language)
  }, [language])

  useEffect(() => {
    if (hasSearched) {
      window.scrollTo({
        top: 0,
        behavior: 'smooth',
      })
    }
  }, [hasSearched])

  const handleClear = () => {
    setTopic('')
    setContent('')
    setError('')
    setCached(false)
    setHasSearched(false)

    window.scrollTo({
      top: 0,
      behavior: 'smooth',
    })
  }

  const handleSearch = async (selectedTopic?: string) => {
    const searchTopic = (selectedTopic ?? topic).trim()

    if (!searchTopic || loading) return

    setTopic(searchTopic)
    setContent('')
    setError('')
    setCached(false)
    setHasSearched(true)
    setLoading(true)

    try {
      const response = await fetch(`${API_URL}/generate-topic`, {
          method: 'POST',
          headers: {
              'Content-Type': 'application/json',
              Accept: 'application/json',
          },
          body: JSON.stringify({
              topic: searchTopic,
              language: language,
          }),
      })

      const data = await response.json()

      if (!response.ok || !data.success) {
        throw new Error(
          data.message || 'Unable to generate interview material.',
        )
      }

      setContent(data.content)
      setCached(data.cached === true)
    } catch (err) {
      setError(
        err instanceof Error
          ? err.message
          : 'Something went wrong. Please try again.',
      )
    } finally {
      setLoading(false)
    }
  }

  return (
    <main className="min-h-screen bg-slate-50 px-4 py-6 sm:py-10">
      <div className="mx-auto max-w-5xl">
        {!hasSearched ? (
          <header className="flex flex-col items-center pt-8 sm:pt-12">
            <div className="mb-5 rounded-2xl bg-orange-100 px-4 py-2 text-3xl">
              🧠
            </div>

            <h1 className="text-center text-3xl font-bold tracking-tight text-slate-900 sm:text-5xl">
              Magento Interview Prep
            </h1>

            <p className="mt-3 text-center text-sm text-slate-600 sm:text-base">
              Practical Magento 2 concepts and interview preparation.
            </p>
          </header>
        ) : (
          <header className="mb-5 flex items-center gap-3 border-b border-slate-200 pb-4">
            <div className="rounded-xl bg-orange-100 px-3 py-2 text-xl">
              🧠
            </div>

            <div>
              <h1 className="text-xl font-bold text-slate-900">
                Magento Interview Prep
              </h1>
              <p className="text-xs text-slate-500">
                Magento 2 Technical Notes
              </p>
            </div>
          </header>
        )}

        <section
          className={`mx-auto w-full ${
            hasSearched ? 'max-w-5xl' : 'mt-8 max-w-2xl'
          }`}
        >
          <div className="mb-3 flex items-center justify-end gap-2">
            <label
              htmlFor="language"
              className="text-sm font-medium text-slate-600"
            >
              Language:
            </label>

            <select
              id="language"
              value={language}
              onChange={(event) =>
                setLanguage(event.target.value as Language)
              }
              disabled={loading}
              className="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 outline-none focus:border-orange-400 disabled:opacity-50"
            >
              {languages.map((item) => (
                <option key={item.code} value={item.code}>
                  {item.label}
                </option>
              ))}
            </select>
          </div>

          <div
            className={`flex flex-col gap-2 rounded-2xl border border-slate-200 bg-white shadow-lg shadow-slate-200/60 sm:flex-row ${
              hasSearched ? 'p-2' : 'p-3'
            }`}
          >
            <input
              type="text"
              value={topic}
              onChange={(event) => setTopic(event.target.value)}
              onKeyDown={(event) => {
                if (event.key === 'Enter') handleSearch()
              }}
              placeholder="Search Magento topics..."
              className={`min-w-0 flex-1 rounded-xl px-4 text-slate-800 outline-none placeholder:text-slate-400 ${
                hasSearched ? 'py-2.5 text-sm' : 'py-4 text-base'
              }`}
            />

            <button
              onClick={() => handleSearch()}
              disabled={!topic.trim() || loading}
              className={`rounded-xl bg-orange-600 font-semibold text-white transition hover:bg-orange-700 disabled:cursor-not-allowed disabled:opacity-50 ${
                hasSearched ? 'px-6 py-2.5 text-sm' : 'px-8 py-4'
              }`}
            >
              {loading ? 'Generating...' : 'Search'}
            </button>

            {hasSearched && (
              <button
                onClick={handleClear}
                disabled={loading}
                className="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-50"
              >
                ✕ Clear
              </button>
            )}
          </div>
        </section>

        {!hasSearched && (
          <section className="mx-auto mt-8 max-w-4xl">
            <p className="mb-4 text-center text-xs font-semibold uppercase tracking-wider text-slate-400">
              Popular Magento Interview Topics
            </p>

            <div className="flex flex-wrap justify-center gap-2">
              {popularTopics.map((item) => (
                <button
                  key={item}
                  onClick={() => handleSearch(item)}
                  disabled={loading}
                  className="rounded-full border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 disabled:cursor-not-allowed disabled:opacity-50 sm:text-sm"
                >
                  {item}
                </button>
              ))}
            </div>
          </section>
        )}

        {loading && (
          <div className="mt-8 text-center">
            <div className="mx-auto h-8 w-8 animate-spin rounded-full border-4 border-orange-200 border-t-orange-600" />

            <p className="mt-3 text-sm font-medium text-slate-600">
              Preparing Magento interview material...
            </p>
          </div>
        )}

        {error && (
          <div className="mt-6 rounded-xl border border-red-200 bg-red-50 p-5 text-red-700">
            <p className="font-semibold">Something went wrong</p>
            <p className="mt-2 text-sm">{error}</p>
          </div>
        )}

        {content && !loading && (
          <section className="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <div className="mb-6 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
              <div>
                <p className="text-xs font-semibold uppercase tracking-wider text-orange-600">
                  Magento Technical Notes
                </p>

                <h2 className="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">
                  {topic}
                </h2>
              </div>

              <span className="rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-700">
                {cached ? '⚡ Cached Result' : '✦ AI Generated'}
              </span>
            </div>

            <article className="markdown-content">
              <ReactMarkdown remarkPlugins={[remarkGfm]}>
                {content}
              </ReactMarkdown>
            </article>
          </section>
        )}

        {!hasSearched && (
          <footer className="mt-10 pb-4 text-center text-xs text-slate-400">
            Built for Magento developers, by developers.
          </footer>
        )}
      </div>
    </main>
  )
}

export default Page