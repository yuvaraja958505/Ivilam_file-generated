import React, { useState } from 'react';
import axios from 'axios';
import { Upload, FileText, CheckCircle2, AlertCircle, Loader2, Link2, User, Plus, X, ListFilter } from 'lucide-react';
import { motion, AnimatePresence } from 'framer-motion';
import { getApiUrl } from '../utils/api';

const ExcelUpload = () => {
    const [file, setFile] = useState(null);
    const [uploading, setUploading] = useState(false);
    const [status, setStatus] = useState(null); // 'success', 'error', 'mapping'
    const [message, setMessage] = useState('');

    // Mapping state
    const [mappingData, setMappingData] = useState(null);
    const [nameIdx, setNameIdx] = useState('');
    const [fileMappings, setFileMappings] = useState([{ label: '', idx: '' }]);

    const handleFileChange = (e) => {
        const selectedFile = e.target.files[0];
        if (selectedFile) {
            setFile(selectedFile);
            resetState();
        }
    };

    const resetState = () => {
        setStatus(null);
        setMessage('');
        setMappingData(null);
        setNameIdx('');
        setFileMappings([{ label: '', idx: '' }]);
    };

    const handleUpload = async () => {
        if (!file) return;

        setUploading(true);
        const formData = new FormData();
        formData.append('file', file);

        try {
            const api_url = getApiUrl('upload');
            const response = await axios.post(api_url, formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });

            if (response.data.status === 'success' || response.data.status === 'require_mapping') {
                setStatus('mapping');
                setMappingData(response.data);
                // Attempt to auto-match name
                const headers = response.data.headers;
                const nameMatch = headers.findIndex(h => h.toLowerCase().includes('name'));
                if (nameMatch !== -1) setNameIdx(nameMatch.toString());
            } else {
                setStatus('error');
                setMessage(response.data.message);
            }
        } catch (error) {
            setStatus('error');
            setMessage('Server error: ' + error.message);
        } finally {
            setUploading(false);
        }
    };

    const addFileMapping = () => {
        setFileMappings([...fileMappings, { label: '', idx: '' }]);
    };

    const removeFileMapping = (index) => {
        setFileMappings(fileMappings.filter((_, i) => i !== index));
    };

    const updateFileMapping = (index, field, value) => {
        const newMappings = [...fileMappings];
        newMappings[index][field] = value;

        // If index is changed, automatically set label if empty
        if (field === 'idx' && !newMappings[index].label) {
            newMappings[index].label = mappingData.headers[value];
        }

        setFileMappings(newMappings);
    };

    const handleConfirmMapping = async () => {
        const validMappings = fileMappings.filter(m => m.idx !== '');
        if (nameIdx === '' || validMappings.length === 0) {
            alert("Please select a Name column and at least one File column.");
            return;
        }

        setUploading(true);
        try {
            const api_url = getApiUrl('save_mapping');
            const response = await axios.post(api_url, {
                temp_id: mappingData.temp_id,
                extension: mappingData.extension,
                name_idx: parseInt(nameIdx),
                file_mappings: validMappings.map(m => ({ label: m.label, idx: parseInt(m.idx) }))
            });

            if (response.data.status === 'success') {
                setStatus('success');
                setMessage(response.data.message);
                setFile(null);
                setMappingData(null);
            } else {
                setStatus('error');
                setMessage(response.data.message);
            }
        } catch (error) {
            setStatus('error');
            setMessage('Server error: ' + error.message);
        } finally {
            setUploading(false);
        }
    };

    return (
        <div className="animate-fade-in">
            <div className="page-header">
                <div className="header-text">
                    <h1>Import Data</h1>
                    <p>Upload your Excel or CSV file to begin multi-file automation.</p>
                </div>
            </div>

            <AnimatePresence mode="wait">
                {status !== 'mapping' ? (
                    <motion.div
                        key="upload-view"
                        initial={{ opacity: 0, scale: 0.95 }}
                        animate={{ opacity: 1, scale: 1 }}
                        exit={{ opacity: 0, scale: 0.95 }}
                        className="card"
                        style={{ maxWidth: '800px' }}
                    >
                        <div
                            className="upload-zone"
                            onClick={() => document.getElementById('fileInput').click()}
                        >
                            <input
                                type="file"
                                id="fileInput"
                                hidden
                                accept=".xlsx,.csv"
                                onChange={handleFileChange}
                            />
                            <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', gap: '1rem' }}>
                                <div style={{
                                    background: 'rgba(37, 99, 235, 0.1)',
                                    padding: '20px',
                                    borderRadius: '50%',
                                    color: 'var(--primary)'
                                }}>
                                    <Upload size={40} />
                                </div>
                                <div>
                                    <h3 style={{ fontSize: '1.25rem', marginBottom: '0.25rem' }}>
                                        {file ? file.name : "Click to select file"}
                                    </h3>
                                    <p style={{ color: 'var(--text-dim)', fontSize: '0.875rem' }}>
                                        Supports .xlsx and .csv files
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div style={{ marginTop: '2rem', display: 'flex', justifyContent: 'flex-end', gap: '1rem', alignItems: 'center' }}>
                            <AnimatePresence>
                                {status === 'success' && (
                                    <motion.div
                                        initial={{ opacity: 0, x: 10 }}
                                        animate={{ opacity: 1, x: 0 }}
                                        style={{ display: 'flex', alignItems: 'center', gap: '0.5rem', color: 'var(--success)' }}
                                    >
                                        <CheckCircle2 size={18} />
                                        <span style={{ fontSize: '0.875rem' }}>{message}</span>
                                    </motion.div>
                                )}
                            </AnimatePresence>

                            <button
                                className="btn btn-primary"
                                disabled={!file || uploading}
                                onClick={handleUpload}
                                style={{ minWidth: '150px', justifyContent: 'center' }}
                            >
                                {uploading ? (
                                    <>
                                        <Loader2 className="animate-spin" size={18} />
                                        <span>Analyzing...</span>
                                    </>
                                ) : (
                                    <>
                                        <ListFilter size={18} />
                                        <span>Next Step: Map</span>
                                    </>
                                )}
                            </button>
                        </div>
                    </motion.div>
                ) : (
                    <motion.div
                        key="mapping-view"
                        initial={{ opacity: 0, scale: 0.95 }}
                        animate={{ opacity: 1, scale: 1 }}
                        exit={{ opacity: 0, scale: 0.95 }}
                        className="card"
                        style={{ maxWidth: '1000px' }}
                    >
                        <div className="header-text" style={{ marginBottom: '2rem' }}>
                            <h2>Advanced Multi-Column Mapping</h2>
                            <p>
                                Select the Name column and all the columns containing file links to download.
                            </p>
                        </div>

                        <div className="mapping-grid">
                            {/* Left Side: Mapping Configuration */}
                            <div>
                                <div className="form-group" style={{ marginBottom: '2rem' }}>
                                    <label className="form-label">
                                        <User size={16} /> Name Column
                                    </label>
                                    <select
                                        className="form-control"
                                        value={nameIdx}
                                        onChange={(e) => setNameIdx(e.target.value)}
                                    >
                                        <option value="">-- Choose Name --</option>
                                        {mappingData.headers.map((h, i) => (
                                            <option key={i} value={i}>{h}</option>
                                        ))}
                                    </select>
                                </div>

                                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '1rem' }}>
                                    <label className="form-label" style={{ marginBottom: 0 }}>
                                        <Link2 size={16} /> File Download Columns
                                    </label>
                                    <button className="btn btn-sm" onClick={addFileMapping}>
                                        <Plus size={14} /> Add
                                    </button>
                                </div>

                                {fileMappings.map((mapping, index) => (
                                    <div key={index} style={{
                                        background: 'rgba(255,255,255,0.03)',
                                        padding: '1rem',
                                        borderRadius: '8px',
                                        marginBottom: '1rem',
                                        border: '1px solid rgba(255,255,255,0.05)'
                                    }}>
                                        <div style={{ display: 'flex', gap: '0.5rem', marginBottom: '0.5rem', alignItems: 'center' }}>
                                            <input
                                                type="text"
                                                className="form-control"
                                                placeholder="Label (e.g. Aadhar)"
                                                style={{ padding: '0.5rem' }}
                                                value={mapping.label}
                                                onChange={(e) => updateFileMapping(index, 'label', e.target.value)}
                                            />
                                            {fileMappings.length > 1 && (
                                                <button
                                                    style={{ background: 'none', border: 'none', color: 'var(--danger)', cursor: 'pointer' }}
                                                    onClick={() => removeFileMapping(index)}
                                                >
                                                    <X size={16} />
                                                </button>
                                            )}
                                        </div>
                                        <select
                                            className="form-control"
                                            value={mapping.idx}
                                            onChange={(e) => updateFileMapping(index, 'idx', e.target.value)}
                                            style={{ padding: '0.5rem' }}
                                        >
                                            <option value="">-- Select Column --</option>
                                            {mappingData.headers.map((h, i) => (
                                                <option key={i} value={i}>{h}</option>
                                            ))}
                                        </select>
                                    </div>
                                ))}
                            </div>

                            {/* Right Side: Data Preview */}
                            <div>
                                <h4 style={{ fontSize: '0.875rem', color: 'var(--text-dim)', marginBottom: '1rem' }}>
                                    Data Preview
                                </h4>
                                <div className="table-container" style={{ maxHeight: '500px' }}>
                                    <table className="data-table" style={{ fontSize: '0.75rem' }}>
                                        <thead>
                                            <tr>
                                                {mappingData.headers.map((h, i) => {
                                                    const isName = nameIdx == i;
                                                    const isFile = fileMappings.some(m => m.idx == i);
                                                    return (
                                                        <th key={i} style={{
                                                            background: isName ? 'rgba(37, 99, 235, 0.2)' : (isFile ? 'rgba(16, 185, 129, 0.2)' : 'transparent'),
                                                            color: isName ? 'var(--primary)' : (isFile ? 'var(--success)' : 'inherit'),
                                                            padding: '0.75rem 1rem'
                                                        }}>
                                                            <div style={{
                                                                maxWidth: '150px',
                                                                overflow: 'hidden',
                                                                textOverflow: 'ellipsis',
                                                                whiteSpace: 'nowrap'
                                                            }}>
                                                                {h}
                                                            </div>
                                                        </th>
                                                    );
                                                })}
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {mappingData.preview_rows.map((row, ri) => (
                                                <tr key={ri}>
                                                    {row.map((cell, ci) => {
                                                        const isName = nameIdx == ci;
                                                        const isFile = fileMappings.some(m => m.idx == ci);
                                                        return (
                                                            <td key={ci} style={{
                                                                background: isName ? 'rgba(37, 99, 235, 0.05)' : (isFile ? 'rgba(16, 185, 129, 0.05)' : 'transparent'),
                                                                color: isName || isFile ? 'white' : 'var(--text-dim)',
                                                                padding: '0.75rem 1rem'
                                                            }}>
                                                                <div style={{
                                                                    maxWidth: '180px',
                                                                    overflow: 'hidden',
                                                                    textOverflow: 'ellipsis',
                                                                    whiteSpace: 'nowrap'
                                                                }}>
                                                                    {cell}
                                                                </div>
                                                            </td>
                                                        );
                                                    })}
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '1rem', marginTop: '3rem' }}>
                            <button className="btn" onClick={resetState}>Cancel</button>
                            <button
                                className="btn btn-primary"
                                disabled={uploading || nameIdx === '' || !fileMappings.some(m => m.idx !== '')}
                                onClick={handleConfirmMapping}
                                style={{ minWidth: '200px', justifyContent: 'center' }}
                            >
                                {uploading ? <Loader2 className="animate-spin" size={18} /> : <CheckCircle2 size={18} />}
                                <span>Confirm & Import All Columns</span>
                            </button>
                        </div>
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
};

export default ExcelUpload;
