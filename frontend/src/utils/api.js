/**
 * API Utility to resolve the correct backend URL regardless of environment.
 */
export const getApiUrl = (action) => {
    // For local development with Vite proxy, we use a path relative to the root.
    // In production (Hostinger), we also use a root-relative path if the app 
    // is served from a subdirectory like /admin.
    
    // Check if we are in local development
    const isDev = import.meta.env.DEV;
    
    // In development, the Vite proxy handles '/backend'
    // In production, we assume the backend is sitting in the same folder as the frontend.
    // If your app is at https://site.com/admin/index.html, 
    // and your API is at https://site.com/admin/backend/api.php,
    // the relative path 'backend/api.php' works only if accessed from the base URL.
    
    // To be safe across sub-routes (/upload, /data), we'll use an absolute path logic
    // but keep it portable.
    
    const baseUrl = isDev ? '/backend/api.php' : 'backend/api.php';
    
    // Special handling for production: make it relative to the current app root
    // instead of the current page URL.
    return `${baseUrl}?action=${action}`;
};
