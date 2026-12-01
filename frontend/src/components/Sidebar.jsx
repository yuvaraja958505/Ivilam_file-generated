import React from 'react';
import { NavLink } from 'react-router-dom';
import { LayoutDashboard, FileUp, Database, Settings, Download, X } from 'lucide-react';

const Sidebar = ({ isOpen, onClose }) => {
    return (
        <aside className={`sidebar ${isOpen ? 'open' : ''}`}>
            <div className="sidebar-header-mobile">
                <span>Navigation</span>
                <button className="sidebar-close-btn" onClick={onClose}>
                    <X size={20} />
                </button>
            </div>

            <div className="logo">
                <div style={{ background: '#2563eb', padding: '8px', borderRadius: '10px', display: 'flex' }}>
                    <Download size={24} color="white" />
                </div>
                <span>ExcelAutomator</span>
            </div>
            
            <nav className="nav-links">
                <li className="nav-item">
                    <NavLink to="/" className={({ isActive }) => `nav-link ${isActive ? 'active' : ''}`} end onClick={onClose}>
                        <LayoutDashboard size={20} />
                        <span>Dashboard</span>
                    </NavLink>
                </li>
                <li className="nav-item">
                    <NavLink to="/upload" className={({ isActive }) => `nav-link ${isActive ? 'active' : ''}`} onClick={onClose}>
                        <FileUp size={20} />
                        <span>Upload Excel</span>
                    </NavLink>
                </li>
                <li className="nav-item">
                    <NavLink to="/data" className={({ isActive }) => `nav-link ${isActive ? 'active' : ''}`} onClick={onClose}>
                        <Database size={20} />
                        <span>Data List</span>
                    </NavLink>
                </li>
                <li className="nav-item">
                    <NavLink to="/settings" className={({ isActive }) => `nav-link ${isActive ? 'active' : ''}`} onClick={onClose}>
                        <Settings size={20} />
                        <span>Settings</span>
                    </NavLink>
                </li>
            </nav>

            <div className="sidebar-footer">
                <p>v1.0.0 Premium Admin</p>
            </div>
        </aside>
    );
};

export default Sidebar;
