# Smart Door - Kubernetes Deployment Guide

## Prasyarat

- Kubernetes cluster sudah berjalan
- `kubectl` CLI sudah installed dan configured
- Docker image sudah di-build dan di-push ke registry

## Langkah Deployment

### 1. Build dan Push Docker Image
```bash
# Build image
docker build -t yourusername/smartdoor:latest .

# Login ke Docker Registry (Docker Hub / Private Registry)
docker login

# Push image
docker push yourusername/smartdoor:latest
```

### 2. Update Image di YAML (jika perlu)
Edit `k8s/smartdoor-deployment.yaml` dan ubah:
```yaml
image: yourusername/smartdoor:latest
```

### 3. Deploy ke Kubernetes
```bash
# Apply semua resources
kubectl apply -f k8s/smartdoor-deployment.yaml

# Atau deploy hanya namespace dan resources tertentu
kubectl apply -f k8s/smartdoor-deployment.yaml -n smartdoor
```

### 4. Verifikasi Deployment
```bash
# Cek namespace
kubectl get namespaces

# Cek pods
kubectl get pods -n smartdoor

# Cek services
kubectl get services -n smartdoor

# Cek deployments
kubectl get deployments -n smartdoor

# Cek detailed status
kubectl describe deployment smartdoor-web -n smartdoor
```

### 5. Lihat Logs
```bash
# Logs dari pod tertentu
kubectl logs -n smartdoor deployment/smartdoor-web

# Follow logs (live)
kubectl logs -f -n smartdoor deployment/smartdoor-web

# Logs dari MySQL
kubectl logs -n smartdoor deployment/smartdoor-db
```

### 6. Akses Aplikasi
```bash
# Dapatkan external IP dari LoadBalancer
kubectl get svc -n smartdoor

# Akses via IP atau hostname
http://EXTERNAL-IP
```

## File Breakdown

### ConfigMap
- Menyimpan konfigurasi non-sensitif (host, database, username)
- Dapat di-update tanpa rebuild image

### Secrets
- Menyimpan password dan data sensitif
- Encrypted di etcd (Kubernetes)

### PersistentVolume & PersistentVolumeClaim
- Menyimpan data MySQL secara persistent
- Data tetap ada meski pod di-restart

### Deployments
- **smartdoor-db**: MySQL database (1 replica)
- **smartdoor-web**: PHP web application (2-5 replicas via HPA)

### Service
- **smartdoor-db**: ClusterIP (internal only)
- **smartdoor-web**: LoadBalancer (accessible from outside)

### HorizontalPodAutoscaler (HPA)
- Auto-scale web pods berdasarkan CPU dan memory usage
- Minimum 2 pods, maximum 5 pods

## Perintah Berguna

### Masuk ke Pod (exec)
```bash
# Masuk ke container web
kubectl exec -it -n smartdoor deployment/smartdoor-web -- bash

# Masuk ke MySQL
kubectl exec -it -n smartdoor deployment/smartdoor-db -- mysql -u root -p smartdoor_db
```

### Update Secrets
```bash
kubectl delete secret smartdoor-secrets -n smartdoor
kubectl create secret generic smartdoor-secrets \
  --from-literal=MYSQL_PASSWORD=newpassword \
  --from-literal=MYSQL_ROOT_PASSWORD=newrootpassword \
  -n smartdoor
```

### Scale Manual
```bash
# Scale web deployment ke 3 replicas
kubectl scale deployment smartdoor-web --replicas=3 -n smartdoor
```

### Delete Deployment
```bash
# Delete semua resources di namespace
kubectl delete namespace smartdoor

# Atau delete individual resources
kubectl delete -f k8s/smartdoor-deployment.yaml
```

## Networking

- Pods bisa saling komunikasi via DNS names (e.g., `smartdoor-db:3306`)
- Service `smartdoor-web` expose port 80 via LoadBalancer
- Service `smartdoor-db` hanya accessible dalam cluster

## Storage

- MySQL data disimpan di PersistentVolume
- Jika pod di-restart, data tetap tersimpan
- Untuk production, gunakan managed storage (EBS, GCE Persistent Disk, dll)

## Monitoring & Logging (Optional)

Untuk production, tambahkan:

1. **Prometheus** untuk metrics
2. **Grafana** untuk visualization
3. **ELK Stack** untuk centralized logging
4. **Jaeger** untuk distributed tracing

## Tips Production

1. Gunakan private Docker registry
2. Implement resource quotas dan limits
3. Setup ingress dengan SSL/TLS
4. Implement pod disruption budgets
5. Setup backup strategy untuk database
6. Monitor resource usage dan optimize
7. Implement security policies (RBAC, NetworkPolicy)
8. Use managed Kubernetes (EKS, GKE, AKS) untuk reliability
