import React, { useState, useEffect } from 'react';
import axios from 'axios';
import { Search, Download, Folder, CheckCircle, XCircle, Loader2, FileArchive, FileText, Check, AlertCircle } from 'lucide-react';
import { motion, AnimatePresence } from 'framer-motion';
import { getApiUrl } from '../utils/api';

const DataList = () => {
    const [data, setData] = useState([]);
    const [search, setSearch] = useState('');
    const [loading, setLoading] = useState(true);
    const [downloadingId, setDownloadingId] = useState(null);
    const [activeTab, setActiveTab] = useState('incomplete');

    useEffect(() => {
        fetchData();
    }, []);

    const fetchData = async () => {
        try {
            const api_url = getApiUrl('get_data');
            const response = await axios.get(api_url);
            if (response.data.status === 'success') {
                setData(response.data.data);
            }
        } catch (error) {
            console.error("Error fetching data:", error);
        } finally {
            setLoading(false);
        }
    };

    const handleDownloadAll = async (id) => {
        setDownloadingId(id);
        try {
            const api_url = getApiUrl(`download&id=${id}`);
            const response = await axios.get(api_url, { responseType: 'blob' });

            // Check if response is JSON (error) or BLOB
            if (response.data.type === 'application/json') {
                const text = await response.data.text();
                const errorData = JSON.parse(text);
                alert("Bulk download failed: " + (errorData.message || "Unknown error"));
            } else {
                // Success: Create blob link and click it
                const url = window.URL.createObjectURL(new Blob([response.data]));
                const link = document.createElement('a');
                link.href = url;

                // Get filename from headers if exists
                const contentDisposition = response.headers['content-disposition'];
                let filename = `documents_${id}.zip`;
                if (contentDisposition) {
                    const match = contentDisposition.match(/filename="(.+)"/);
                    if (match) filename = match[1];
                }

                link.setAttribute('download', filename);
                document.body.appendChild(link);
                link.click();
                link.remove();
                window.URL.revokeObjectURL(url);
            }
            fetchData();
        } catch (error) {
            console.error("Download error:", error);
            alert("Network error occurred during download.");
        } finally {
            setDownloadingId(null);
        }
    };

    const filteredData = data.filter(item => {
        const matchesSearch = item.name.toLowerCase().includes(search.toLowerCase());
        const matchesTab = activeTab === 'completed' ? item.status === 'success' : item.status !== 'success';
        return matchesSearch && matchesTab;
    });
    return (
        <div className="animate-fade-in">
            <div className="page-header">
                <div className="header-text">
                    <h1>Multi-File Management</h1>
                    <p>Manage automated documentation downloads for all students/staff.</p>
                </div>

                <div className="search-container">
                    <Search
                        size={20}
                        style={{ position: 'absolute', left: '1rem', top: '50%', transform: 'translateY(-50%)', color: 'var(--text-dim)' }}
                    />
                    <input
                        type="text"
                        placeholder="Search by name..."
                        className="form-control"
                        style={{ paddingLeft: '3rem' }}
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                    />
                </div>
            </div>

            <div style={{ display: 'flex', gap: '1rem', marginBottom: '1.5rem' }}>
                <button 
                    onClick={() => setActiveTab('incomplete')}
                    style={{ 
                        background: activeTab === 'incomplete' ? 'var(--primary)' : 'rgba(255,255,255,0.05)', 
                        color: activeTab === 'incomplete' ? '#fff' : 'var(--text-dim)',
                        border: activeTab === 'incomplete' ? '1px solid var(--primary)' : '1px solid rgba(255,255,255,0.1)', 
                        padding: '0.5rem 1.5rem', 
                        borderRadius: '6px', 
                        fontWeight: '600', 
                        cursor: 'pointer', 
                        transition: 'all 0.2s',
                        display: 'flex',
                        alignItems: 'center',
                        gap: '0.5rem'
                    }}
                >
                    <AlertCircle size={18} /> 
                    Incomplete
                </button>
                <button 
                    onClick={() => setActiveTab('completed')}
                    style={{ 
                        background: activeTab === 'completed' ? 'var(--success)' : 'rgba(255,255,255,0.05)', 
                        color: activeTab === 'completed' ? '#fff' : 'var(--text-dim)',
                        border: activeTab === 'completed' ? '1px solid var(--success)' : '1px solid rgba(255,255,255,0.1)', 
                        padding: '0.5rem 1.5rem', 
                        borderRadius: '6px', 
                        fontWeight: '600', 
                        cursor: 'pointer', 
                        transition: 'all 0.2s',
                        display: 'flex',
                        alignItems: 'center',
                        gap: '0.5rem'
                    }}
                >
                    <CheckCircle size={18} />
                    Completed
                </button>
            </div>

            <div className="table-container">
                {loading ? (
                    <div style={{ padding: '4rem', textAlign: 'center', color: 'var(--text-dim)' }}>
                        <Loader2 className="animate-spin" style={{ margin: '0 auto 1rem auto' }} size={32} />
                        <p>Synchronizing with database...</p>
                    </div>
                ) : (
                    <table className="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Full Name</th>
                                <th>Documents to Collect</th>
                                <th>Overall Status</th>
                                <th style={{ textAlign: 'center' }}>Automation Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <AnimatePresence>
                                {filteredData.length === 0 ? (
                                    <tr>
                                        <td colSpan="5" style={{ textAlign: 'center', padding: '3rem', color: 'var(--text-dim)' }}>
                                            No records found.
                                        </td>
                                    </tr>
                                ) : (
                                    filteredData.map((item, index) => (
                                        <motion.tr
                                            key={item.id}
                                            initial={{ opacity: 0 }}
                                            animate={{ opacity: 1 }}
                                            exit={{ opacity: 0 }}
                                            layout
                                        >
                                            <td style={{ color: 'var(--text-dim)' }}>{index + 1}</td>
                                            <td style={{ fontWeight: 600 }}>{item.name}</td>
                                            <td>
                                                <div style={{ display: 'flex', flexWrap: 'wrap', gap: '0.5rem' }}>
                                                    {item.files && item.files.map((file, fi) => (
                                                        <div
                                                            key={fi}
                                                            style={{
                                                                display: 'flex',
                                                                alignItems: 'center',
                                                                gap: '0.25rem',
                                                                fontSize: '0.75rem',
                                                                padding: '0.25rem 0.5rem',
                                                                borderRadius: '4px',
                                                                background: file.status === 'success' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(255,255,255,0.05)',
                                                                color: file.status === 'success' ? 'var(--success)' : (file.status === 'failed' ? 'var(--danger)' : 'var(--text-dim)'),
                                                                border: '1px solid rgba(255,255,255,0.05)'
                                                            }}
                                                        >
                                                            {file.status === 'success' ? <Check size={12} /> : (file.status === 'failed' ? <AlertCircle size={12} /> : <FileText size={12} />)}
                                                            {file.label}
                                                        </div>
                                                    ))}
                                                </div>
                                            </td>
                                            <td>
                                                {item.status === 'success' && <span className="badge badge-success">Completed</span>}
                                                {item.status === 'failed' && <span className="badge badge-failed">Incomplete</span>}
                                                {item.status === 'pending' && <span className="badge badge-pending">Ready</span>}
                                            </td>
                                            <td style={{ textAlign: 'center' }}>
                                                <div style={{ display: 'flex', justifyContent: 'center', gap: '0.5rem' }}>
                                                    <button
                                                        className="btn btn-sm btn-primary"
                                                        style={{
                                                            background: item.status === 'success' ? 'var(--success)' : 'var(--primary)',
                                                            padding: '0.5rem 1rem'
                                                        }}
                                                        disabled={downloadingId === item.id}
                                                        onClick={() => handleDownloadAll(item.id)}
                                                    >
                                                        {downloadingId === item.id ? (
                                                            <Loader2 size={16} className="animate-spin" />
                                                        ) : (
                                                            item.status === 'success' ? <FileArchive size={16} /> : <Download size={16} />
                                                        )}
                                                        <span>{item.status === 'success' ? 'Redownload All' : 'Download All & Zip'}</span>

                                                    </button>
                                                </div>
                                            </td>
                                        </motion.tr>
                                    ))
                                )}
                            </AnimatePresence>
                        </tbody>
                    </table>
                )}
            </div>
        </div>
    );
};

export default DataList;
