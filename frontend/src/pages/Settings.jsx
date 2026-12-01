import React, { useState, useEffect } from 'react';
import axios from 'axios';
import { Settings as SettingsIcon, Save, Folder, Shield, Cloud } from 'lucide-react';
import { motion } from 'framer-motion';
import { getApiUrl } from '../utils/api';

const Settings = () => {
    return (
        <div className="animate-fade-in">
            <div className="page-header">
                <div className="header-text">
                    <h1>Configuration</h1>
                    <p>Manage your application preferences and system security.</p>
                </div>
            </div>

            <div className="stats-grid">
                <div className="card" style={{ padding: '1.5rem' }}>
                    <div className="stat-icon" style={{ background: 'rgba(37, 99, 235, 0.1)', color: 'var(--primary)' }}>
                        <Cloud size={20} />
                    </div>
                    <div style={{ fontWeight: 600, marginBottom: '0.5rem' }}>Direct Download Streaming</div>
                    <p style={{ color: 'var(--text-dim)', fontSize: '0.875rem' }}>
                        Files are now streamed directly to your browser's default download folder. No files are stored permanently on the server.
                    </p>
                </div>
                <div className="card" style={{ padding: '1.5rem' }}>
                    <div className="stat-icon" style={{ background: 'rgba(16, 185, 129, 0.1)', color: 'var(--success)' }}>
                        <Shield size={20} />
                    </div>
                    <div style={{ fontWeight: 600, marginBottom: '0.5rem' }}>Security Protocol</div>
                    <p style={{ color: 'var(--text-dim)', fontSize: '0.875rem' }}>
                        All downloads are served via secure HTTP headers with integrity verification and automatic server-side cleanup.
                    </p>
                </div>
            </div>

            <div style={{ marginTop: '3rem', opacity: 0.7 }}>
                <p style={{ fontSize: '0.875rem', color: 'var(--text-dim)', textAlign: 'center' }}>
                    Advanced configuration options have been streamlined for a better user experience.
                </p>
            </div>
        </div>
    );
};


export default Settings;
