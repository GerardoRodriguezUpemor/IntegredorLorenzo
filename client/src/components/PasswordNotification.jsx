import React, { useState } from 'react';
import { AlertCircle, X, Key } from 'lucide-react';

const PasswordNotification = () => {
  const [showNotification, setShowNotification] = useState(true);
  const [showModal, setShowModal] = useState(false);
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [success, setSuccess] = useState(false);

  if (!showNotification && !showModal) return null;

  const handleSubmit = (e) => {
    e.preventDefault();
    if (password === confirmPassword && password.length >= 6) {
      // Simular cambio exitoso
      setSuccess(true);
      setTimeout(() => {
        setShowModal(false);
        setShowNotification(false);
      }, 2000);
    } else {
      alert("Las contraseñas no coinciden o son menores a 6 caracteres.");
    }
  };

  return (
    <>
      {/* Notificación (Top Bar) */}
      {showNotification && !showModal && (
        <div style={{
          background: 'var(--warning)',
          color: '#000',
          padding: '0.75rem 1rem',
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center',
          fontWeight: 500,
          zIndex: 1000
        }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '0.5rem' }}>
            <AlertCircle size={20} />
            <span>Por tu seguridad, te recomendamos cambiar la contraseña asignada por defecto.</span>
          </div>
          <div style={{ display: 'flex', gap: '1rem', alignItems: 'center' }}>
            <button 
              onClick={() => setShowModal(true)}
              style={{
                background: '#000',
                color: 'var(--warning)',
                border: 'none',
                padding: '0.3rem 0.8rem',
                borderRadius: '4px',
                cursor: 'pointer',
                fontWeight: 'bold'
              }}
            >
              Cambiar ahora
            </button>
            <X size={20} style={{ cursor: 'pointer' }} onClick={() => setShowNotification(false)} />
          </div>
        </div>
      )}

      {/* Modal de Cambio de Contraseña */}
      {showModal && (
        <div style={{
          position: 'fixed', top: 0, left: 0, right: 0, bottom: 0,
          backgroundColor: 'rgba(0,0,0,0.7)',
          display: 'flex', alignItems: 'center', justifyContent: 'center',
          zIndex: 10000, backdropFilter: 'blur(4px)'
        }}>
          <div className="glass-panel" style={{ width: '400px', padding: '2rem', position: 'relative' }}>
            <button 
              onClick={() => setShowModal(false)}
              style={{ position: 'absolute', top: '1rem', right: '1rem', background: 'transparent', border: 'none', color: 'var(--text-main)', cursor: 'pointer' }}
            >
              <X size={24} />
            </button>

            <div style={{ display: 'flex', alignItems: 'center', gap: '0.5rem', marginBottom: '1.5rem', color: 'var(--primary)' }}>
              <Key size={28} />
              <h2 style={{ fontSize: '1.5rem', margin: 0, color: 'var(--text-main)' }}>Asignar Contraseña</h2>
            </div>
            
            {success ? (
              <div style={{ color: 'var(--success)', textAlign: 'center', padding: '2rem 0' }}>
                <AlertCircle size={48} style={{ margin: '0 auto 1rem' }} />
                <h3>¡Contraseña actualizada exitosamente!</h3>
              </div>
            ) : (
              <form onSubmit={handleSubmit} style={{ display: 'flex', flexDirection: 'column', gap: '1rem' }}>
                <div className="form-group">
                  <label style={{ display: 'block', marginBottom: '0.5rem', color: 'var(--text-muted)' }}>Nueva Contraseña</label>
                  <input 
                    type="password" 
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    className="form-control" 
                    placeholder="Mínimo 6 caracteres"
                    required
                    style={{ width: '100%', padding: '0.75rem', background: 'rgba(255,255,255,0.05)', border: '1px solid var(--border-glass)', color: '#fff', borderRadius: '4px' }}
                  />
                </div>
                <div className="form-group">
                  <label style={{ display: 'block', marginBottom: '0.5rem', color: 'var(--text-muted)' }}>Confirmar Contraseña</label>
                  <input 
                    type="password" 
                    value={confirmPassword}
                    onChange={(e) => setConfirmPassword(e.target.value)}
                    className="form-control" 
                    placeholder="Repite la contraseña"
                    required
                    style={{ width: '100%', padding: '0.75rem', background: 'rgba(255,255,255,0.05)', border: '1px solid var(--border-glass)', color: '#fff', borderRadius: '4px' }}
                  />
                </div>
                <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '1rem', marginTop: '1rem' }}>
                  <button type="button" onClick={() => setShowModal(false)} className="btn btn-outline" style={{ background: 'transparent', color: 'var(--text-main)', border: '1px solid var(--border-glass)', padding: '0.5rem 1rem', cursor: 'pointer', borderRadius: '4px' }}>
                    Cancelar
                  </button>
                  <button type="submit" className="btn btn-primary" style={{ background: 'var(--primary)', color: '#fff', border: 'none', padding: '0.5rem 1rem', cursor: 'pointer', borderRadius: '4px', fontWeight: 'bold' }}>
                    Guardar Contraseña
                  </button>
                </div>
              </form>
            )}
          </div>
        </div>
      )}
    </>
  );
};

export default PasswordNotification;