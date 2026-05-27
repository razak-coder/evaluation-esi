import React, { useState, useEffect } from 'react';
import { Form, Button, Alert, Spinner } from 'react-bootstrap';
import EvaluationService from '../services/evaluation.service';
import ReferentielService from '../services/referentiel.service';

function EvaluationForm({ onSuccess, onCancel }) {
  const [form, setForm] = useState({
    enseignant_id: '',
    matiere_id: '',
    semestre: 'S1',
    annee_academique: '2024-2025',
    criteres: [{ critere_id: '', note: '' }],
  });
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');
  const [enseignants, setEnseignants] = useState([]);
  const [matieres, setMatieres] = useState([]);
  const [criteres, setCriteres] = useState([]);
  const [loadingRefs, setLoadingRefs] = useState(true);

  useEffect(() => {
    loadReferentiels();
  }, []);

  const loadReferentiels = async () => {
    setLoadingRefs(true);
    try {
      const [ens, mat, crit] = await Promise.all([
        ReferentielService.getEnseignants(),
        ReferentielService.getMatieres(),
        ReferentielService.getCriteres(),
      ]);
      setEnseignants(ens);
      setMatieres(mat);
      setCriteres(crit);
    } catch (err) {
      setError('Erreur lors du chargement des listes de référence');
    } finally {
      setLoadingRefs(false);
    }
  };

  const handleChange = (e) => {
    setForm({ ...form, [e.target.name]: e.target.value });
  };

  const handleCritereChange = (index, field, value) => {
    const newCriteres = [...form.criteres];
    newCriteres[index][field] = value;
    setForm({ ...form, criteres: newCriteres });
  };

  const addCritere = () => {
    setForm({ ...form, criteres: [...form.criteres, { critere_id: '', note: '' }] });
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setLoading(true);
    setError('');
    setSuccess('');
    try {
      await EvaluationService.createEvaluation(form);
      setSuccess('Évaluation soumise avec succès !');
      if (onSuccess) onSuccess();
    } catch (err) {
      setError(err.message || 'Erreur lors de la soumission');
    } finally {
      setLoading(false);
    }
  };

  if (loadingRefs) {
    return <div className="text-center p-4"><Spinner /></div>;
  }

  return (
    <Form onSubmit={handleSubmit}>
      {error && <Alert variant="danger">{error}</Alert>}
      {success && <Alert variant="success">{success}</Alert>}
      <Form.Group className="mb-3">
        <Form.Label>Enseignant</Form.Label>
        <Form.Select name="enseignant_id" value={form.enseignant_id} onChange={handleChange} required>
          <option value="">Sélectionner</option>
          {enseignants.map((ens) => (
            <option key={ens.id} value={ens.id}>{ens.nom}</option>
          ))}
        </Form.Select>
      </Form.Group>
      <Form.Group className="mb-3">
        <Form.Label>Matière</Form.Label>
        <Form.Select name="matiere_id" value={form.matiere_id} onChange={handleChange} required>
          <option value="">Sélectionner</option>
          {matieres.map((mat) => (
            <option key={mat.id} value={mat.id}>{mat.nom}</option>
          ))}
        </Form.Select>
      </Form.Group>
      <Form.Group className="mb-3">
        <Form.Label>Semestre</Form.Label>
        <Form.Select name="semestre" value={form.semestre} onChange={handleChange} required>
          <option value="S1">S1</option>
          <option value="S2">S2</option>
        </Form.Select>
      </Form.Group>
      <Form.Group className="mb-3">
        <Form.Label>Année académique</Form.Label>
        <Form.Control name="annee_academique" value={form.annee_academique} onChange={handleChange} required />
      </Form.Group>
      <hr />
      <h5>Critères</h5>
      {form.criteres.map((crit, idx) => (
        <div key={idx} className="d-flex gap-2 mb-2 align-items-center">
          <Form.Select
            value={crit.critere_id}
            onChange={e => handleCritereChange(idx, 'critere_id', e.target.value)}
            required
          >
            <option value="">Critère</option>
            {criteres.map((c) => (
              <option key={c.id} value={c.id}>{c.nom}</option>
            ))}
          </Form.Select>
          <Form.Control
            type="number"
            min="1"
            max="5"
            step="0.1"
            value={crit.note}
            onChange={e => handleCritereChange(idx, 'note', e.target.value)}
            placeholder="Note (1-5)"
            required
          />
        </div>
      ))}
      <Button variant="secondary" onClick={addCritere} className="mb-3">Ajouter un critère</Button>
      <div className="d-flex gap-2">
        <Button variant="primary" type="submit" disabled={loading}>
          {loading ? <Spinner size="sm" /> : 'Soumettre'}
        </Button>
        {onCancel && <Button variant="outline-secondary" onClick={onCancel}>Annuler</Button>}
      </div>
    </Form>
  );
}

export default EvaluationForm; 