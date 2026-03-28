import { usePage } from '@inertiajs/vue3';

export function useTranslation() {
  const page = usePage();
  
  const __ = (key) => {
    const translations = page.props.translations || {};
    return translations[key] || key;
  };
  
  return { __ };
}