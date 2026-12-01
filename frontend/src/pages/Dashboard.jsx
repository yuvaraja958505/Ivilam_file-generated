import React, { useState, useEffect } from 'react';
import axios from 'axios';
import { Database, CheckCircle, XCircle, TrendingUp } from 'lucide-react';
import { motion } from 'framer-motion';
import { getApiUrl } from '../utils/api';

const Dashboard = () => {
    const [stats, setStats] = useState({
        total_imported: 0,
        success_downloads: 0,
        failed_downloads: 0
    });
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        fetchStats();
    }, []);

    const fetchStats = async () => {
        try {
            const api_url = getApiUrl('get_stats');
            const response = await axios.get(api_url);
            if (response.data.status === 'success') {
                setStats(response.data.stats);
            }
        } catch (error) {
            console.error("Error fetching stats:", error);
        } finally {
            setLoading(false);
        }
    };

    const containerVariants = {
        hidden: { opacity: 0 },
        visible: {
            opacity: 1,
            transition: { staggerChildren: 0.1 }
        }
    };

    const itemVariants = {
        hidden: { y: 20, opacity: 0 },
        visible: { y: 0, opacity: 1 }
    };

    return (
        <motion.div 
            className="animate-fade-in"
            initial="hidden"
            animate="visible"
            variants={containerVariants}
        >
            <div className="page-header">
                <div className="header-text">
                    <h1>Overview</h1>
                    <p>Monitor your file automation activity here.</p>
                </div>
            </div>

            <div className="stats-grid">
                <motion.div className="card" variants={itemVariants}>
                    <div className="stat-icon"><Database size={24} /></div>
                    <div className="stat-value">{stats.total_imported}</div>
                    <div className="stat-label">Total Items Imported</div>
                </motion.div>
                <motion.div className="card" variants={itemVariants}>
                    <div className="stat-icon" style={{ background: 'rgba(16, 185, 129, 0.1)', color: 'var(--success)' }}>
                        <CheckCircle size={24} />
                    </div>
                    <div className="stat-value">{stats.success_downloads}</div>
                    <div className="stat-label">Successful Downloads</div>
                </motion.div>
                <motion.div className="card" variants={itemVariants}>
                    <div className="stat-icon" style={{ background: 'rgba(239, 68, 68, 0.1)', color: 'var(--danger)' }}>
                        <XCircle size={24} />
                    </div>
                    <div className="stat-value">{stats.failed_downloads}</div>
                    <div className="stat-label">Failed Attempts</div>
                </motion.div>
            </div>

            <div className="card" style={{ padding: '2rem' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '1rem', marginBottom: '1.5rem' }}>
                    <TrendingUp color="var(--primary)" />
                    <h3 style={{ fontSize: '1.25rem' }}>System Health</h3>
                </div>
                <div style={{ background: 'rgba(255,255,255,0.03)', height: '8px', borderRadius: '4px', overflow: 'hidden' }}>
                    <div style={{ 
                        width: `${stats.total_imported > 0 ? (stats.success_downloads / stats.total_imported) * 100 : 0}%`, 
                        background: 'var(--primary)', 
                        height: '100%',
                        transition: 'width 1s ease-in-out'
                    }}></div>
                </div>
                <p style={{ marginTop: '1rem', color: 'var(--text-dim)', fontSize: '0.875rem' }}>
                    Success rate: {stats.total_imported > 0 ? ((stats.success_downloads / stats.total_imported) * 100).toFixed(1) : 0}%
                </p>
            </div>
        </motion.div>
    );
};

export default Dashboard;
