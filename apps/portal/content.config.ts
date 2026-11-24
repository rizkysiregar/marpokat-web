import { defineCollection, defineContentConfig, z } from '@nuxt/content'

export default defineContentConfig({
  collections: {
    docs: defineCollection({
      type: 'page',
      source: 'docs/*.md',
      schema: z.object({ kicker: z.string().optional() }),
    }),
    legal: defineCollection({
      type: 'page',
      source: 'legal/*.md',
      schema: z.object({ updated: z.string(), lead: z.string() }),
    }),
  },
})
